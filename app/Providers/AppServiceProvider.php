<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\HomepageSection;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Promotion;
use App\Models\Refund;
use App\Models\Review;
use App\Models\Role;
use App\Models\StoreSetting;
use App\Models\User;
use App\Policies\AuditLogPolicy;
use App\Policies\BannerPolicy;
use App\Policies\BrandPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\CmsPagePolicy;
use App\Policies\ContactMessagePolicy;
use App\Policies\CouponPolicy;
use App\Policies\DeliveryZonePolicy;
use App\Policies\HomepageSectionPolicy;
use App\Policies\InventoryPolicy;
use App\Policies\OrderPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\ProductPolicy;
use App\Policies\PromotionPolicy;
use App\Policies\ReviewPolicy;
use App\Policies\RolePolicy;
use App\Policies\StoreSettingPolicy;
use App\Policies\UserPolicy;
use App\Services\AdminLiveStateService;
use App\Services\AdminNotificationService;
use App\Support\CatalogCache;
use App\Support\PhpVersionGuard;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Illuminate\Support\Facades\Schema;
use App\Support\ProductionConfigGuard;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $environment = (string) $this->app->environment();
        PhpVersionGuard::check(PHP_VERSION, $environment);
        ProductionConfigGuard::check(
            $environment,
            (bool) config('app.debug', false),
            is_string(config('app.key')) ? config('app.key') : null,
        );

        static $bootstrapped = false;
        if (! $bootstrapped && ! $this->app->runningUnitTests() && (bool) config('app.auto_migrate_seed', true)) {
            $bootstrapped = true;
            try {
                if (! Schema::hasTable('migrations')) {
                    Artisan::call('migrate', ['--force' => true]);
                } else {
                    Artisan::call('migrate', ['--force' => true]);
                }
                $seedMarker = storage_path('framework/.seeded');
                if (! is_file($seedMarker)) {
                    Artisan::call('db:seed', ['--force' => true]);
                    @file_put_contents($seedMarker, now()->toDateTimeString());
                }
                $cloudMarker = storage_path('framework/.cloudinary_migrated_v9');
                $cloudReady = (string) (config('services.cloudinary.cloud_name') ?: env('CLOUDINARY_CLOUD_NAME')) !== ''
                    && (string) (config('services.cloudinary.api_key') ?: env('CLOUDINARY_API_KEY')) !== ''
                    && (string) (config('services.cloudinary.api_secret') ?: env('CLOUDINARY_API_SECRET')) !== '';
                if ($cloudReady && ! is_file($cloudMarker)) {
                    $lock = storage_path('framework/.cloudinary_migrating.lock');
                    $lockOk = !is_file($lock) || (time() - (int) @filemtime($lock) > 300);
                    if ($lockOk) {
                        @file_put_contents($lock, (string) time());
                        $cmd = new \App\Console\Commands\MigrateMediaToCloudinary();
                        $cmd->setLaravel($this->app);
                        $cmd->setOutput(new \Illuminate\Console\OutputStyle(new \Symfony\Component\Console\Input\ArrayInput([]), new \Symfony\Component\Console\Output\NullOutput()));
                        $exit = $cmd->migrate(false);
                        @unlink($lock);
                        if ($exit === 0) {
                            @file_put_contents($cloudMarker, now()->toDateTimeString());
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Auto migrate/seed failed: '.$e->getMessage());
            }
        }

        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Brand::class, BrandPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Banner::class, BannerPolicy::class);
        Gate::policy(HomepageSection::class, HomepageSectionPolicy::class);
        Gate::policy(StoreSetting::class, StoreSettingPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Inventory::class, InventoryPolicy::class);
        Gate::policy(Coupon::class, CouponPolicy::class);
        Gate::policy(Promotion::class, PromotionPolicy::class);
        Gate::policy(Review::class, ReviewPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(CmsPage::class, CmsPagePolicy::class);
        Gate::policy(ContactMessage::class, ContactMessagePolicy::class);
        Gate::policy(DeliveryZone::class, DeliveryZonePolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);

        Order::created(function (Order $order): void {
            app(AdminNotificationService::class)->orderPlaced($order);
        });
        Order::updated(function (Order $order): void {
            if ($order->wasChanged('status')) {
                app(AdminNotificationService::class)->orderStatusChanged($order);
            }
        });
        ContactMessage::created(function (ContactMessage $message): void {
            app(AdminNotificationService::class)->contactMessageReceived($message);
        });
        Review::created(function (Review $review): void {
            if (! $review->is_approved) {
                app(AdminNotificationService::class)->reviewReceived($review);
            }
        });
        Inventory::created(function (Inventory $inventory): void {
            if ($inventory->manage_stock && $inventory->quantity <= $inventory->low_stock_threshold) {
                app(AdminNotificationService::class)->inventoryLow($inventory);
            }
        });
        Inventory::updated(function (Inventory $inventory): void {
            $wasLow = (int) $inventory->getOriginal('quantity') <= (int) $inventory->getOriginal('low_stock_threshold');
            $isLow = $inventory->manage_stock && $inventory->quantity <= $inventory->low_stock_threshold;

            if (! $wasLow && $isLow) {
                app(AdminNotificationService::class)->inventoryLow($inventory);
            }
        });

        $this->registerCacheInvalidation();

        View::composer('layouts.admin', function (ViewInstance $view): void {
            $user = auth()->user();

            if ($user instanceof User) {
                $view->with('adminLiveInitial', app(AdminLiveStateService::class)->snapshot($user));
            }
        });

        View::composer(['layouts.storefront', 'layouts.storefront-page', 'layouts.storefront-product'], function (ViewInstance $view): void {
            $announcement = '';
            $wishlistIds = [];

            try {
                if (Schema::hasTable('store_settings')) {
                    $announcement = trim((string) (StoreSetting::query()->where('key', 'store.announcement')->value('value') ?? ''));
                }

                $user = auth()->user();
                if ($user instanceof User && Schema::hasTable('wishlists') && Schema::hasTable('wishlist_items')) {
                    $wishlist = Wishlist::query()->where('user_id', $user->id)->first();
                    if ($wishlist) {
                        $wishlistIds = WishlistItem::query()
                            ->where('wishlist_id', $wishlist->id)
                            ->pluck('product_id')
                            ->map(static fn ($id): int => (int) $id)
                            ->all();
                    }
                }
            } catch (\Throwable) {
                $announcement = '';
                $wishlistIds = [];
            }

            $view->with('layoutAnnouncement', $announcement);
            $view->with('layoutWishlistIds', $wishlistIds);
        });

        $this->configureRateLimiters();
    }

    private function configureRateLimiters(): void
    {
        RateLimiter::for('login', fn (Request $request): array => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
            Limit::perMinute(5)->by('acct:'.strtolower((string) $request->input('email', '')).'|'.$request->ip()),
        ]);

        RateLimiter::for('two-factor', function (Request $request): array {
            $user = $request->user();
            $userKey = $request->session()->get('login.2fa.user_id') ?? ($user !== null ? $user->id : 'anon');

            return [
                Limit::perMinute(6)->by('2fa-ip:'.$request->ip()),
                Limit::perMinute(5)->by('2fa-u:'.$userKey),
            ];
        });

        RateLimiter::for('register', fn (Request $request): Limit => Limit::perMinute(5)->by('ip:'.$request->ip()));

        RateLimiter::for('contact', fn (Request $request): Limit => Limit::perMinute(5)->by('contact:'.$request->ip()));

        RateLimiter::for('order-track', fn (Request $request): array => [
            Limit::perMinute(10)->by('track-ip:'.$request->ip()),
            Limit::perMinute(5)->by('track-ord:'.strtolower(trim((string) $request->input('order_number', ''))).'|'.$request->ip()),
        ]);

        RateLimiter::for('password-reset', fn (Request $request): array => [
            Limit::perMinute(5)->by('ip:'.$request->ip()),
            Limit::perMinute(3)->by('acct:'.strtolower((string) $request->input('email', ''))),
        ]);

        RateLimiter::for('cart', fn (Request $request): Limit => Limit::perMinute(60)->by(
            $request->user() ? 'u:'.$request->user()->id : 'ip:'.$request->ip()
        ));

        RateLimiter::for('checkout', fn (Request $request): Limit => Limit::perMinute(20)->by(
            $request->user() ? 'u:'.$request->user()->id : 'ip:'.$request->ip()
        ));

        RateLimiter::for('payment-confirm', fn (Request $request): Limit => Limit::perMinute(20)->by(
            $request->user() ? 'u:'.$request->user()->id : 'ip:'.$request->ip()
        ));

        RateLimiter::for('webhooks', fn (Request $request): Limit => Limit::perMinute(120)->by('wh:'.$request->ip()));

        RateLimiter::for('search', fn (Request $request): Limit => Limit::perMinute(60)->by(
            $request->user() ? 'u:'.$request->user()->id : 'ip:'.$request->ip()
        ));

        RateLimiter::for('admin', fn (Request $request): Limit => Limit::perMinute(120)->by(
            $request->user() ? 'adm:'.$request->user()->id : 'ip:'.$request->ip()
        ));
    }

    private function registerCacheInvalidation(): void
    {
        $catalogModels = [
            Product::class,
            ProductImage::class,
            ProductVariant::class,
            Category::class,
            Brand::class,
            Banner::class,
            HomepageSection::class,
            StoreSetting::class,
            Review::class,
            Inventory::class,
            DeliveryZone::class,
            Coupon::class,
            Promotion::class,
        ];

        foreach ($catalogModels as $modelClass) {
            $modelClass::saved(static fn () => CatalogCache::invalidate());
            $modelClass::deleted(static fn () => CatalogCache::invalidate());

            if (method_exists($modelClass, 'restored')) {
                $modelClass::restored(static fn () => CatalogCache::invalidate());
            }
        }

        foreach ([Order::class, Payment::class, Refund::class, User::class] as $dashboardModel) {
            $dashboardModel::saved(static fn () => CatalogCache::invalidateDashboard());
            $dashboardModel::deleted(static fn () => CatalogCache::invalidateDashboard());
        }
    }
}




