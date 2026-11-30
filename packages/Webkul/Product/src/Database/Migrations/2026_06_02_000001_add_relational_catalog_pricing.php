<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalog_products', function (Blueprint $table) {
            $table->boolean('price_is_custom')->default(false);
        });

        Schema::table('catalog_bundles', function (Blueprint $table) {
            $table->decimal('price', 12, 4)->nullable();
            $table->boolean('included')->default(false);
        });

        DB::table('catalog_products')->where('type', 'bundle')->update(['type' => 'service']);
    }

    public function down(): void
    {
        Schema::table('catalog_bundles', function (Blueprint $table) {
            $table->dropColumn(['price', 'included']);
        });

        Schema::table('catalog_products', function (Blueprint $table) {
            $table->dropColumn('price_is_custom');
        });
    }
};
