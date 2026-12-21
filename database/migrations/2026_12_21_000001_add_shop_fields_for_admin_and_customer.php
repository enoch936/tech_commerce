<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cms_pages')) {
            Schema::create('cms_pages', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('slug')->unique();
                $table->string('title');
                $table->longText('body')->nullable();
                $table->string('meta_title')->nullable();
                $table->string('meta_description', 500)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('contact_messages')) {
            Schema::create('contact_messages', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('name');
                $table->string('email');
                $table->string('phone', 50)->nullable();
                $table->string('subject')->nullable();
                $table->text('message');
                $table->string('status', 30)->default('new')->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('customer_notes')) {
            Schema::create('customer_notes', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('note');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('delivery_zones')) {
            Schema::create('delivery_zones', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('name');
                $table->string('city')->index();
                $table->decimal('fee', 12, 2)->default(0);
                $table->decimal('free_shipping_threshold', 12, 2)->nullable();
                $table->string('estimated_days', 50)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('reviews') && ! Schema::hasColumn('reviews', 'admin_reply')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->text('admin_reply')->nullable()->after('body');
                $table->timestamp('replied_at')->nullable()->after('approved_at');
            });
        }

        if (Schema::hasTable('order_status_histories') && ! Schema::hasColumn('order_status_histories', 'changed_by')) {
            Schema::table('order_status_histories', function (Blueprint $table) {
                $table->foreignId('changed_by')->nullable()->after('note')->constrained('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('order_status_histories') && Schema::hasColumn('order_status_histories', 'changed_by')) {
            Schema::table('order_status_histories', function (Blueprint $table) {
                $table->dropConstrainedForeignId('changed_by');
            });
        }

        if (Schema::hasTable('reviews') && Schema::hasColumn('reviews', 'admin_reply')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->dropColumn(['admin_reply', 'replied_at']);
            });
        }

        Schema::dropIfExists('delivery_zones');
        Schema::dropIfExists('customer_notes');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('cms_pages');
    }
};
