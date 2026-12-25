<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys=OFF');
            Schema::create('wishlists_tmp', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
                $table->string('session_id')->nullable()->index();
                $table->string('name')->default('Default');
                $table->boolean('is_default')->default(true);
                $table->timestamps();
            });
            DB::statement('INSERT INTO wishlists_tmp (id,user_id,session_id,name,is_default,created_at,updated_at) SELECT id,user_id,session_id,name,is_default,created_at,updated_at FROM wishlists');
            Schema::drop('wishlists');
            Schema::rename('wishlists_tmp', 'wishlists');
            DB::statement('PRAGMA foreign_keys=ON');
            return;
        }

        Schema::table('wishlists', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // no-op
    }
};
