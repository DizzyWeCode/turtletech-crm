<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * `discount_percent` was never read or written by the catalog composition flow;
     * component discounts are expressed through the pivot `price` instead.
     */
    public function up(): void
    {
        Schema::table('catalog_bundles', function (Blueprint $table) {
            $table->dropColumn('discount_percent');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('catalog_bundles', function (Blueprint $table) {
            $table->decimal('discount_percent', 5, 2)->default(0)->after('quantity');
        });
    }
};
