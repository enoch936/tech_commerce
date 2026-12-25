<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('store_settings')) {
            foreach ([
                'store.address' => 'Addis Ababa, Ethiopia',
                'store.phone' => '+251 00 000 0000',
                'store.email' => 'hello@easytech.example',
                'store.opening_hours' => 'Mon–Sat, 9:00–19:00 EAT',
            ] as $key => $placeholder) {
                DB::table('store_settings')->where('key', $key)->where('value', $placeholder)->update(['value' => '']);
            }
        }

        if (Schema::hasTable('cms_pages')) {
            $safePages = [
                'shipping-returns' => [
                    '<p>Fast delivery across Addis Ababa and Ethiopia. Unused items in original packaging may be returned within 7 days.</p>',
                    '<p>Please contact the store team for current shipping and return details before ordering.</p>',
                ],
                'warranty' => [
                    '<p>Every laptop and custom rig includes a 12-month local hardware warranty serviced by our technicians.</p>',
                    '<p>Please contact the store team to confirm the warranty for a specific product.</p>',
                ],
                'privacy' => [
                    '<p>We collect only the details needed to fulfil orders and protect your account. Card details never touch Easy Tech servers.</p>',
                    '<p>The store privacy policy is being updated. Contact the store team if you need information about personal data before ordering.</p>',
                ],
                'terms' => [
                    '<p>Prices, stock, and order totals are verified server-side at checkout.</p>',
                    '<p>Prices, product availability, delivery and payment details are shown at checkout. Contact the store team with questions before ordering.</p>',
                ],
            ];

            foreach ($safePages as $slug => [$oldBody, $newBody]) {
                DB::table('cms_pages')->where('slug', $slug)->where('body', $oldBody)->update(['body' => $newBody]);
            }
        }

        if (! Schema::hasTable('products') || ! Schema::hasTable('categories')) {
            return;
        }

        $accessoriesId = DB::table('categories')->where('slug', 'accessories')->value('id');
        if (! $accessoriesId) {
            $attributes = [
                'name' => 'Accessories',
                'slug' => 'accessories',
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('categories', 'description')) {
                $attributes['description'] = 'Browse accessories';
            }
            if (Schema::hasColumn('categories', 'is_active')) {
                $attributes['is_active'] = true;
            }
            if (Schema::hasColumn('categories', 'sort_order')) {
                $attributes['sort_order'] = 999;
            }
            $accessoriesId = DB::table('categories')->insertGetId($attributes);
        }

        $laptopsId = DB::table('categories')->where('slug', 'laptops')->value('id');
        if (! $laptopsId) {
            return;
        }

        DB::table('products')
            ->where('category_id', $laptopsId)
            ->where(function ($query): void {
                $query->where('name', 'like', '%stand%')
                    ->orWhere('name', 'like', '%backpack%')
                    ->orWhere('name', 'like', '%bag%');
            })
            ->update(['category_id' => $accessoriesId]);
    }

    public function down(): void
    {
        // The migration intentionally does not restore placeholder contact or policy text.
    }
};
