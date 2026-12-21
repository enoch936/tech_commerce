<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['slug' => 'admin', 'name' => 'Admin', 'description' => 'Full store access', 'is_default' => false],
            ['slug' => 'staff', 'name' => 'Staff', 'description' => 'Store operations access', 'is_default' => false],
            ['slug' => 'customer', 'name' => 'Customer', 'description' => 'Default storefront customer', 'is_default' => true],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(['slug' => $role['slug']], $role);
        }

        $permissions = [
            'users' => ['view users', 'create users', 'edit users', 'delete users'],
            'roles' => ['view roles', 'create roles', 'edit roles', 'delete roles', 'assign roles'],
            'permissions' => ['view permissions', 'create permissions', 'edit permissions', 'delete permissions'],
            'catalog' => ['view categories', 'create categories', 'edit categories', 'delete categories', 'view brands', 'create brands', 'edit brands', 'delete brands', 'view products', 'create products', 'edit products', 'delete products'],
            'inventory' => ['view inventories', 'adjust inventories', 'view inventory movements', 'manage inventories'],
            'sales' => ['view carts', 'manage carts', 'view orders', 'create orders', 'edit orders', 'cancel orders', 'manage order statuses', 'view payments', 'manage payments', 'view refunds', 'create refunds', 'manage refunds', 'view shipments', 'create shipments', 'manage shipments'],
            'marketing' => ['view coupons', 'create coupons', 'edit coupons', 'delete coupons', 'view promotions', 'create promotions', 'edit promotions', 'delete promotions', 'view banners', 'create banners', 'edit banners', 'delete banners'],
            'customers' => ['view addresses', 'manage addresses', 'view wishlists', 'manage wishlists', 'view reviews', 'approve reviews', 'delete reviews'],
            'content' => ['view store settings', 'edit store settings', 'view homepage sections', 'edit homepage sections', 'view notifications', 'send notifications'],
            'system' => ['view audit logs', 'export audit logs', 'view reports', 'manage integrations'],
        ];

        $allSlugs = [];

        foreach ($permissions as $group => $slugs) {
            foreach ($slugs as $slug) {
                Permission::query()->updateOrCreate([
                    'slug' => $slug,
                ], [
                    'name' => ucfirst($slug),
                    'group' => $group,
                    'description' => ucfirst($slug),
                ]);

                $allSlugs[] = $slug;
            }
        }

        $admin = Role::query()->where('slug', 'admin')->firstOrFail();
        $staff = Role::query()->where('slug', 'staff')->firstOrFail();
        $customer = Role::query()->where('slug', 'customer')->firstOrFail();

        $admin->permissions()->sync(Permission::query()->whereIn('slug', $allSlugs)->pluck('id'));
        $staff->permissions()->sync(Permission::query()->whereIn('slug', [
            'view users',
            'edit users',
            'view categories',
            'view brands',
            'view products',
            'create products',
            'edit products',
            'view inventories',
            'adjust inventories',
            'view inventory movements',
            'view orders',
            'create orders',
            'edit orders',
            'manage order statuses',
            'view payments',
            'manage payments',
            'view refunds',
            'create refunds',
            'view shipments',
            'create shipments',
            'view coupons',
            'view promotions',
            'view reviews',
            'approve reviews',
        ])->pluck('id'));
        $customer->permissions()->sync(Permission::query()->whereIn('slug', [
            'view products',
            'view carts',
            'manage carts',
            'view orders',
            'manage addresses',
            'view wishlists',
            'manage wishlists',
            'view reviews',
        ])->pluck('id'));

        $adminEmail = config('app.admin_email') ?: env('ADMIN_EMAIL');
        $adminPassword = config('app.admin_password') ?: env('ADMIN_PASSWORD');

        if (is_string($adminEmail) && filter_var($adminEmail, FILTER_VALIDATE_EMAIL) && is_string($adminPassword)) {
            $adminPassword = trim($adminPassword);

            if ($adminPassword !== '') {
                $adminUser = User::query()->updateOrCreate([
                    'email' => $adminEmail,
                ], [
                    'name' => config('app.admin_name') ?: env('ADMIN_NAME', 'Store Admin'),
                    'password' => Hash::make($adminPassword),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]);

                $adminUser->roles()->syncWithoutDetaching([$admin->id]);
            }
        }
    }
}
