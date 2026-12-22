<?php

namespace App\Services;

use App\Http\Controllers\Admin\AdminController;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\HomepageSection;
use App\Models\Inventory;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AdminLiveStateService
{
    private const REVISION_TABLES = [
        'orders',
        'products',
        'categories',
        'brands',
        'inventories',
        'users',
        'reviews',
        'contact_messages',
        'payments',
        'coupons',
        'promotions',
        'banners',
        'homepage_sections',
        'cms_pages',
        'delivery_zones',
        'roles',
        'store_settings',
    ];

    public function snapshot(User $user): array
    {
        $sharedState = app()->environment('testing')
            ? $this->sharedState()
            : Cache::remember('admin_live_shared_state', now()->addSeconds(5), fn (): array => $this->sharedState());

        return $sharedState + [
            'unread_count' => $this->notifications($user)->whereNull('read_at')->count(),
            'notifications' => $this->notifications($user)
                ->latest('created_at')
                ->limit(8)
                ->get(['id', 'title', 'message', 'data', 'read_at', 'created_at'])
                ->map(static function ($notification): array {
                    /** @var Notification $notification */
                    return [
                        'id' => $notification->id,
                        'title' => $notification->title,
                        'message' => $notification->message,
                        'url' => data_get($notification->data, 'url'),
                        'read' => $notification->read_at !== null,
                        'created_at' => $notification->created_at?->toIso8601String(),
                    ];
                })
                ->values(),
        ];
    }

    private function sharedState(): array
    {
        return [
            'badges' => AdminController::sidebarBadges(),
            'counts' => [
                'products' => Product::query()->count(),
                'categories' => Category::query()->count(),
                'brands' => Brand::query()->count(),
                'orders' => Order::query()->count(),
                'inventory' => Inventory::query()->count(),
                'reviews' => Review::query()->count(),
                'payments' => Payment::query()->count(),
                'users' => User::query()->count(),
                'messages' => ContactMessage::query()->count(),
                'coupons' => Coupon::query()->count(),
                'promotions' => Promotion::query()->count(),
                'banners' => Banner::query()->count(),
                'homepage_sections' => HomepageSection::query()->count(),
                'pages' => CmsPage::query()->count(),
                'delivery_zones' => DeliveryZone::query()->count(),
                'roles' => Role::query()->count(),
            ],
            'revisions' => $this->revisions(),
        ];
    }

    private function notifications(User $user): HasMany
    {
        return $user->notifications()->where('channel', 'admin');
    }

    private function revisions(): array
    {
        $tables = self::REVISION_TABLES;
        $firstTable = array_shift($tables);
        $query = DB::table($firstTable)->selectRaw('? as resource, MAX(updated_at) as updated_at', [$firstTable]);

        foreach ($tables as $table) {
            $tableQuery = DB::table($table)
                ->selectRaw('? as resource, MAX(updated_at) as updated_at', [$table]);

            $query->unionAll($tableQuery);
        }

        return DB::query()
            ->fromSub($query, 'resource_revisions')
            ->pluck('updated_at', 'resource')
            ->all();
    }
}
