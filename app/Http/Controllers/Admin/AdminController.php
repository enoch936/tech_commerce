<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\HomepageSection;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\StoreSetting;
use App\Models\User;
use App\Policies\BannerPolicy;
use App\Policies\HomepageSectionPolicy;
use App\Policies\OrderPolicy;
use App\Policies\ProductPolicy;
use App\Policies\RolePolicy;
use App\Policies\StoreSettingPolicy;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

abstract class AdminController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Banner::class, BannerPolicy::class);
        Gate::policy(HomepageSection::class, HomepageSectionPolicy::class);
        Gate::policy(StoreSetting::class, StoreSettingPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
    }

    protected function attributes(Request $request, string $table, array $keys, array $booleans = []): array
    {
        $data = [];

        foreach ($keys as $key) {
            if (! Schema::hasColumn($table, $key)) {
                continue;
            }

            if (in_array($key, $booleans, true)) {
                $data[$key] = $request->boolean($key) ? 1 : 0;

                continue;
            }

            if ($request->exists($key)) {
                $data[$key] = $request->input($key);
            }
        }

        return $data;
    }

    protected function hasColumn(string $table, string $column): bool
    {
        return Schema::hasColumn($table, $column);
    }

    protected function resolve(string $class, mixed $value): mixed
    {
        return $value instanceof $class ? $value : $class::findOrFail($value);
    }
}
