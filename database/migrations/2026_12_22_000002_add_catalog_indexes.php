<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->index(['is_active', 'is_featured', 'published_at'], 'products_catalog_featured_index');
            $table->index(['category_id', 'is_active', 'price'], 'products_category_active_price_index');
            $table->index(['brand_id', 'is_active', 'price'], 'products_brand_active_price_index');
            $table->index(['is_active', 'rating_average', 'rating_count'], 'products_rating_index');
            $table->index(['is_active', 'is_in_stock', 'price'], 'products_stock_price_index');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->index(['parent_id', 'is_active', 'sort_order'], 'categories_tree_index');
        });

        Schema::table('product_images', function (Blueprint $table) {
            $table->index(['product_id', 'sort_order', 'is_primary'], 'product_images_gallery_index');
            $table->index(['colour_option_value_id'], 'product_images_colour_index');
        });
    }

    public function down(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->dropIndex('product_images_gallery_index');
            $table->dropIndex('product_images_colour_index');
        });
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('categories_tree_index');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_catalog_featured_index');
            $table->dropIndex('products_category_active_price_index');
            $table->dropIndex('products_brand_active_price_index');
            $table->dropIndex('products_rating_index');
            $table->dropIndex('products_stock_price_index');
        });
    }
};
