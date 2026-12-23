<?php

use App\Support\DatabaseCompat;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) || DatabaseCompat::isTiDB()) {
            return;
        }

        if (! Schema::hasIndex('products', 'easytech_products_search_fulltext')) {
            DB::statement('ALTER TABLE products ADD FULLTEXT easytech_products_search_fulltext (name, short_description, description)');
        }
        if (! Schema::hasIndex('categories', 'easytech_categories_search_fulltext')) {
            DB::statement('ALTER TABLE categories ADD FULLTEXT easytech_categories_search_fulltext (name, slug)');
        }
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) || DatabaseCompat::isTiDB()) {
            return;
        }

        if (Schema::hasIndex('products', 'easytech_products_search_fulltext')) {
            DB::statement('ALTER TABLE products DROP INDEX easytech_products_search_fulltext');
        }
        if (Schema::hasIndex('categories', 'easytech_categories_search_fulltext')) {
            DB::statement('ALTER TABLE categories DROP INDEX easytech_categories_search_fulltext');
        }
    }
};
