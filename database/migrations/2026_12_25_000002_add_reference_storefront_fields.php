<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->string('group_name')->nullable()->after('parent_id')->index();
            $table->string('type_name')->nullable()->after('group_name')->index();
            $table->string('icon_key')->nullable()->after('type_name');
            $table->string('thumb_path')->nullable()->after('image_path');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->boolean('is_best_seller')->default(false)->after('is_featured')->index();
            $table->foreignId('pair_product_id')->nullable()->after('is_best_seller')->constrained('products')->nullOnDelete();
            $table->unsignedInteger('display_order')->default(0)->after('pair_product_id')->index();
            $table->string('icon_key')->nullable()->after('display_order');
        });

        Schema::table('wishlists', function (Blueprint $table): void {
            $table->string('session_id')->nullable()->after('user_id')->index();
        });

        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->string('image_url')->nullable();
            $table->string('icon_key')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('service_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->string('name');
            $table->string('phone');
            $table->text('message');
            $table->string('status')->default('new')->index();
            $table->timestamps();
        });

        Schema::create('customer_product_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('session_id')->nullable()->index();
            $table->string('url');
            $table->timestamps();
            $table->index(['product_id', 'session_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_product_photos');
        Schema::dropIfExists('service_requests');
        Schema::dropIfExists('services');

        Schema::table('wishlists', function (Blueprint $table): void {
            $table->dropColumn('session_id');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('pair_product_id');
            $table->dropColumn(['is_best_seller', 'display_order', 'icon_key']);
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropColumn(['group_name', 'type_name', 'icon_key', 'thumb_path']);
        });
    }
};
