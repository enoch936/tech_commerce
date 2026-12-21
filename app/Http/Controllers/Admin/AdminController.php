<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
use App\Models\Promotion;
use App\Models\Review;
use App\Models\Role;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

abstract class AdminController extends Controller
{
    use AuthorizesRequests;

    protected function audit(string $event, ?Model $auditable = null, ?array $old = null, ?array $new = null): void
    {
        app(AuditLogger::class)->record($event, $auditable, $old, $new, Auth::id() ? (int) Auth::id() : null);
    }

    protected function resolve(string $class, mixed $value): mixed
    {
        return $value instanceof $class ? $value : $class::findOrFail($value);
    }

    /**
     * Live badge counts for the admin sidebar.
     *
     * @return array{pending_orders: int, low_stock: int, new_messages: int, pending_reviews: int}
     */
    public static function sidebarBadges(): array
    {
        return [
            'pending_orders' => Order::query()->where('status', 'pending')->count(),
            'low_stock' => Inventory::query()->whereColumn('quantity', '<=', 'low_stock_threshold')->count(),
            'new_messages' => ContactMessage::query()->where('status', 'new')->count(),
            'pending_reviews' => Review::query()->where('is_approved', false)->count(),
        ];
    }

    public static function modelMap(): array
    {
        return [
            Product::class,
            Category::class,
            Brand::class,
            Order::class,
            Inventory::class,
            User::class,
            Role::class,
            Coupon::class,
            Promotion::class,
            Review::class,
            Banner::class,
            HomepageSection::class,
            StoreSetting::class,
            AuditLog::class,
            CmsPage::class,
            ContactMessage::class,
            DeliveryZone::class,
            Payment::class,
        ];
    }
}
