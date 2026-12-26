<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CmsPageController;
use App\Http\Controllers\Admin\CommandPaletteController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeliveryZoneController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\HomepageSectionController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\IntegrationTokenController;
use App\Http\Controllers\Admin\LiveController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\StoreSettingController;
use App\Http\Controllers\Admin\TwoFactorController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\PasswordConfirmationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Auth\WebAuthController;
use App\Http\Controllers\Storefront\AccountController;
use App\Http\Controllers\Storefront\ProductController as StorefrontProductController;
use App\Http\Controllers\Storefront\PublicPageController;
use Illuminate\Support\Facades\Route;

Route::get('/__media_status', function () {
    $out = [];
    $tables = [
        ['product_images','url'],['products','primary_image_url'],['categories','image_path'],['categories','thumb_path'],
        ['brands','logo_path'],['banners','image_url'],['banners','mobile_image_url'],['services','image_url'],
    ];
    foreach ($tables as [$t,$c]) {
        if (!\Illuminate\Support\Facades\Schema::hasTable($t) || !\Illuminate\Support\Facades\Schema::hasColumn($t,$c)) continue;
        $total = \Illuminate\Support\Facades\DB::table($t)->whereNotNull($c)->where($c,'!=','')->count();
        $cloud = \Illuminate\Support\Facades\DB::table($t)->where($c,'like','%res.cloudinary.com/%')->count();
        $local = \Illuminate\Support\Facades\DB::table($t)->whereNotNull($c)->where($c,'!=','')->where($c,'not like','http%')->count();
        $httpOther = \Illuminate\Support\Facades\DB::table($t)->where($c,'like','http%')->where($c,'not like','%res.cloudinary.com/%')->count();
        $out["$t.$c"] = compact('total','cloud','local','httpOther');
    }
    $marker = storage_path('framework/.cloudinary_migrated_v9');
    $lock = storage_path('framework/.cloudinary_migrating.lock');
    $out['_marker_v9'] = is_file($marker);
    $out['_lock'] = is_file($lock);
    $out['_cloudinary_configured'] = filled(config('services.cloudinary.cloud_name')) && filled(config('services.cloudinary.api_key')) && filled(config('services.cloudinary.api_secret'));
    $out['_library_file_exists'] = is_file(public_path('assets/img/library/photo-1496181133206-80ce9b88a853.jpg'));
    $out['_placeholder_exists'] = is_file(public_path('assets/img/product-placeholder.svg'));
    $logPath = storage_path('logs/laravel.log');
    if (is_file($logPath)) {
        $lines = @file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach (array_slice($lines ?: [], -60) as $line) {
            if (str_contains($line, 'Cloudinary') || str_contains($line, 'media references') || str_contains($line, 'Missing local') || str_contains($line, 'upload failed')) $out['_last_log'][] = substr($line, 0, 300);
        }
    }
    return response()->json($out);
});

Route::get('/', function () {
    $config = \App\Models\HomepageSection::query()->where('key', 'reference_config')->value('content') ?: [];
    $settings = \App\Models\StoreSetting::query()->whereIn('key', ['store.address','store.phone','store.email','store.announcement'])->pluck('value', 'key');
    $productsRaw = \App\Models\Product::query()
        ->with([
            'category:id,name,group_name,type_name',
            'images' => fn($q) => $q->orderByDesc('is_primary')->orderBy('sort_order')->select('id','product_id','url','alt_text','sort_order','is_primary','colour_option_value_id','product_variant_id'),
            'attributes:id,product_id,name,value,sort_order',
            'variants:id,product_id,name,price,compare_at_price,currency,stock_quantity,is_active',
            'variants.optionValues:id,value,hex',
            'options.values:id,product_option_id,value,slug,hex,sort_order',
        ])
        ->where('is_active', true)
        ->orderBy('display_order')
        ->get();

    $products = $productsRaw->map(function ($p) {
        $specs = $p->attributes->pluck('value')->filter()->take(4)->implode(' | ');
        if ($specs === '') $specs = $p->short_description ?: '';
        $img = optional($p->images->firstWhere('is_primary', true) ?: $p->images->first())->url ?: $p->primary_image_url ?: '/assets/img/product-placeholder.svg';
        $stock = (int) ($p->variants->sum('stock_quantity') ?: $p->stock_quantity);
        return [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug,
            'category' => $p->category?->name ?? '',
            'price' => (float) $p->price,
            'compare_at_price' => $p->compare_at_price ? (float) $p->compare_at_price : null,
            'is_best_seller' => (bool) $p->is_best_seller,
            'stock' => $stock,
            'image' => $img,
            'specs' => $specs,
        ];
    })->values()->all();

    $bootstrapProducts = $productsRaw->map(function ($p) {
        $specs = $p->attributes->pluck('value')->filter()->take(4)->values()->all();
        if ($specs === []) $specs = array_values(array_filter(preg_split('/\s*\|\s*/', (string) ($p->short_description ?? '')) ?: []));
        $taxonomy = data_get($p, 'meta.taxonomy', []);
        if (!is_array($taxonomy)) $taxonomy = [];
        $primary = optional($p->images->firstWhere('is_primary', true) ?: $p->images->first())->url ?: $p->primary_image_url ?: '/assets/img/product-placeholder.svg';
        return [
            'id' => $p->id,
            'n' => $p->name,
            'slug' => $p->slug,
            'c' => $p->category?->name ?? '',
            'p' => (float) $p->price,
            'old' => $p->compare_at_price ? (float) $p->compare_at_price : null,
            's' => $specs,
            'stock' => (int) ($p->variants->sum('stock_quantity') ?: $p->stock_quantity),
            'best' => (bool) $p->is_best_seller,
            'pair' => $p->pair_product_id,
            'img' => $primary,
            'taxonomy' => array_values($taxonomy),
            'type' => data_get($p->meta, 'type', ''),
        ];
    })->values()->all();

    $maxPrice = max(150000, (int) ceil(max(array_column($products, 'price') ?: [150000]) / 1000) * 1000);
    $brands = \App\Models\Brand::query()->where('is_active', true)->orderBy('name')->get(['id','name'])->map(fn($b)=>['id'=>$b->id,'name'=>$b->name])->all();
    $services = \App\Models\Service::query()->where('is_active', true)->orderBy('sort_order')->get();
    $slides = collect($config['slides'] ?? [])->map(fn($s)=>['bg'=>$s[0]??'#111','fg'=>$s[1]??'#fff','title'=>$s[2]??'','copy'=>$s[3]??'','cat'=>$s[4]??'All','image'=>$s[5]??''])->all();
    $banners = collect($config['banners'] ?? [])->map(fn($b)=>['cat'=>$b[0]??'','label'=>$b[1]??'','target'=>$b[2]??'All','accent'=>$b[3]??'#2457ff','image'=>$b[4]??''])->all();
    $strip = collect($config['strip'] ?? [])->map(fn($s)=>['emoji'=>$s[0]??'','label'=>$s[1]??'','value'=>$s[2]??'All','image'=>$s[3]??''])->all();
    $store = [
        'address' => $settings['store.address'] ?? '',
        'phone' => $settings['store.phone'] ?? '',
        'email' => $settings['store.email'] ?? '',
    ];
    $announcement = $settings['store.announcement'] ?? 'Free delivery in Addis on orders over 5,000 ETB';

    $laneRows = [[], []];
    $emojiMap = ['Groceries'=>'🌾','Drinks'=>'🥤','Bakery and dairy'=>'🍞','Coffee and spices'=>'☕','Traditional clothing'=>'👗','Home'=>'🏠','Baby'=>'🍼','Health and care'=>'🧴','School and office'=>'🎒','Clothing'=>'👕','Beauty'=>'💄','Laptops'=>'💻','Gaming'=>'🎮','Monitors'=>'🖥️','Audio'=>'🎧','Accessories'=>'⌨️','Storage'=>'💾'];
    foreach ($productsRaw as $idx => $p) {
        $cat = $p->category?->name ?? '';
        $emoji = $emojiMap[$cat] ?? '🛍️';
        if ($idx >= 15) {
            $laneRows[$idx % 2][] = ['id'=>$p->id,'name'=>$p->name,'emoji'=>$emoji];
        }
    }
    if (empty($laneRows[0]) && empty($laneRows[1])) {
        foreach ($productsRaw->take(12) as $i => $p) { $cat=$p->category?->name ?? ''; $laneRows[$i%2][]=['id'=>$p->id,'name'=>$p->name,'emoji'=>$emojiMap[$cat]??'🛍️']; }
    }

    $bootstrap = [
        'currency' => 'ETB',
        'maxPrice' => $maxPrice,
        'config' => $config,
        'products' => $bootstrapProducts,
        'wishlist' => [],
        'recent' => [],
    ];

    return view('storefront.reference', compact('products','maxPrice','brands','services','slides','banners','strip','store','announcement','laneRows','bootstrap'));
})->name('home');
Route::get('/products/{slug}', [StorefrontProductController::class, 'show'])->name('products.show');
Route::get('/locale/{locale}', function (string $locale) {
    $locale = in_array($locale, ['en', 'am'], true) ? $locale : 'en';
    session(['locale' => $locale]);
    app()->setLocale($locale);

    return redirect()->back();
})->name('locale.switch');
Route::get('/pages/{slug}', [PublicPageController::class, 'show'])->name('pages.show');
Route::get('/contact', [PublicPageController::class, 'contact'])->name('contact.show');
Route::post('/contact', [PublicPageController::class, 'submitContact'])->middleware('throttle:contact')->name('contact.submit');

Route::get('/orders/track', [AccountController::class, 'showTrack'])->name('orders.track');
Route::post('/orders/track', [AccountController::class, 'track'])->middleware('throttle:order-track')->name('orders.track.submit');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [WebAuthController::class, 'create'])->name('login');
    Route::post('/login', [WebAuthController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('/register', [WebAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register'])->middleware('throttle:register')->name('register.store');
    Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:two-factor')->name('two-factor.challenge.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password-reset')->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [WebAuthController::class, 'destroy'])->name('logout');
    Route::get('/confirm-password', [PasswordConfirmationController::class, 'show'])->name('password.confirm');
    Route::post('/confirm-password', [PasswordConfirmationController::class, 'store'])->middleware('throttle:login')->name('password.confirm.store');
    Route::get('/account', [AccountController::class, 'profile'])->name('account.index');
    Route::patch('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile');
    Route::patch('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::post('/account/addresses', [AccountController::class, 'storeAddress'])->name('account.addresses.store');
    Route::delete('/account/addresses/{address}', [AccountController::class, 'destroyAddress'])->name('account.addresses.destroy');
    Route::post('/account/wishlist/{product}', [AccountController::class, 'toggleWishlist'])->name('account.wishlist.toggle');
    Route::post('/products/{product}/reviews', [AccountController::class, 'storeReview'])->name('products.reviews.store');
    Route::get('/orders', [AccountController::class, 'orders'])->name('orders.index');
    Route::post('/orders/{order}/cancel', [AccountController::class, 'cancelOrder'])->whereNumber('order')->name('orders.cancel');
});

Route::middleware(['auth', 'role:admin,staff', 'admin.2fa', 'throttle:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [CommandPaletteController::class, 'search'])->name('search');
    Route::get('/live', [LiveController::class, 'index'])->name('live');
    Route::patch('/notifications/read-all', [LiveController::class, 'markAllRead'])->name('notifications.readAll');
    Route::patch('/notifications/{notification}/read', [LiveController::class, 'markRead'])
        ->whereNumber('notification')
        ->name('notifications.read');

    Route::get('security/two-factor', [TwoFactorController::class, 'index'])->name('two-factor.index');
    Route::post('security/two-factor/enable', [TwoFactorController::class, 'enable'])->name('two-factor.enable');
    Route::post('security/two-factor/confirm', [TwoFactorController::class, 'confirm'])->middleware('throttle:two-factor')->name('two-factor.confirm');
    Route::post('security/two-factor/recovery-codes', [TwoFactorController::class, 'regenerateRecoveryCodes'])->middleware('password.confirm')->name('two-factor.recovery');
    Route::post('security/two-factor/disable', [TwoFactorController::class, 'disable'])->name('two-factor.disable');

    Route::middleware('role:admin')->group(function (): void {
        Route::get('api-tokens', [IntegrationTokenController::class, 'index'])->name('api-tokens.index');
        Route::post('api-tokens', [IntegrationTokenController::class, 'store'])->name('api-tokens.store');
        Route::delete('api-tokens/{token}', [IntegrationTokenController::class, 'destroy'])->whereNumber('token')->name('api-tokens.destroy');
    });

    Route::get('products/export/csv', [ProductController::class, 'exportCsv'])->name('products.export');
    Route::post('products/import/csv', [ProductController::class, 'importCsv'])->name('products.import');
    Route::post('products/bulk', [ProductController::class, 'bulk'])->name('products.bulk');
    Route::post('products/{product}/duplicate', [ProductController::class, 'duplicate'])->name('products.duplicate');
    Route::patch('products/{product}/quick', [ProductController::class, 'quickUpdate'])->name('products.quick');
    Route::post('products/{product}/images', [ProductController::class, 'uploadImage'])->name('products.images.store');
    Route::patch('products/{product}/images/reorder', [ProductController::class, 'reorderImages'])->name('products.images.reorder');
    Route::patch('products/{product}/images/{image}', [ProductController::class, 'updateImage'])->name('products.images.update');
    Route::delete('products/{product}/images/{image}', [ProductController::class, 'deleteImage'])->name('products.images.destroy');
    Route::resource('products', ProductController::class)->except(['show']);

    Route::patch('categories/reorder', [CategoryController::class, 'reorder'])->name('categories.reorder');
    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('brands', BrandController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('orders/create/manual', [OrderController::class, 'create'])->name('orders.create');
    Route::post('orders/create/manual', [OrderController::class, 'storeManual'])->name('orders.storeManual');
    Route::get('orders/export/csv', [OrderController::class, 'exportCsv'])->name('orders.export');
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::match(['put', 'patch'], 'orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');
    Route::post('orders/{order}/shipments', [OrderController::class, 'addShipment'])->name('orders.shipments.store');
    Route::post('orders/{order}/refund', [OrderController::class, 'refund'])->middleware('password.confirm')->name('orders.refund');
    Route::post('orders/{order}/notes', [OrderController::class, 'addNote'])->name('orders.notes.store');
    Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
    Route::get('orders/{order}/packing-slip', [OrderController::class, 'packingSlip'])->name('orders.packingSlip');

    Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::patch('inventory/{inventory}', [InventoryController::class, 'update'])->name('inventory.update');

    Route::resource('coupons', CouponController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('promotions', PromotionController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('reviews', ReviewController::class)->only(['index', 'update', 'destroy']);

    Route::get('finance', [FinanceController::class, 'index'])->name('finance.index');
    Route::get('finance/export/csv', [FinanceController::class, 'exportCsv'])->name('finance.export');
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export/{type}', [ReportController::class, 'exportCsv'])->name('reports.export');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])->middleware('password.confirm')->name('users.toggleActive');
    Route::post('users/{user}/notes', [UserController::class, 'addNote'])->name('users.notes.store');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware('password.confirm')->name('users.destroy');

    Route::resource('banners', BannerController::class)->except(['show']);
    Route::resource('homepage-sections', HomepageSectionController::class)->except(['show']);
    Route::resource('pages', CmsPageController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('messages', MessageController::class)->only(['index', 'update', 'destroy']);
    Route::resource('delivery-zones', DeliveryZoneController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('audit', [AuditLogController::class, 'index'])->name('audit.index');
    Route::get('audit/export/csv', [AuditLogController::class, 'exportCsv'])->name('audit.export');
    Route::post('sessions/{session}/revoke', [AuditLogController::class, 'revokeSession'])->middleware('password.confirm')->name('sessions.revoke');

    Route::get('settings', [StoreSettingController::class, 'index'])->name('settings.index');
    Route::patch('settings', [StoreSettingController::class, 'update'])->middleware('password.confirm')->name('settings.update');
    Route::resource('roles', RoleController::class)->only(['index', 'create', 'store', 'edit']);
    Route::match(['put', 'patch'], 'roles/{role}', [RoleController::class, 'update'])->middleware('password.confirm')->name('roles.update');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('password.confirm')->name('roles.destroy');
});


