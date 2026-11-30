<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extend `quote_items` into a complete quote-line snapshot table.
     *
     * Every new column is nullable or defaulted so historical rows keep their meaning. The
     * snapshot contract per PRODUCT_CATALOG_FLEXIBILITY_PLAN.md §5 holds per-line values that may
     * no longer match the live catalog: `item_type`, `description`, `unit` and `metadata`
     * capture what was sold at quote time; `catalog_product_id` links the line to the new
     * catalog while `product_id` keeps referencing the legacy `products` table (now nullable so
     * custom quote lines need no catalog entry).
     */
    public function up(): void
    {
        Schema::table('quote_items', function (Blueprint $table) {
            $table->integer('product_id')->unsigned()->nullable()->change();

            $table->unsignedInteger('catalog_product_id')->nullable()->index();
            $table->string('item_type', 16)->default('catalog')->index();
            $table->text('description')->nullable();
            $table->string('unit', 32)->nullable();
            $table->json('metadata')->nullable();
        });

        /**
         * The catalog link never removes a quote line: only its catalog entry may vanish, and
         * the snapshot fields keep the commercial terms intact.
         */
        Schema::table('quote_items', function (Blueprint $table) {
            $table->foreign('catalog_product_id')
                ->references('id')->on('catalog_products')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('quote_items', 'catalog_product_id')) {
            return;
        }

        Schema::table('quote_items', function (Blueprint $table) {
            $table->dropForeign(['catalog_product_id']);
            $table->dropColumn(['catalog_product_id', 'item_type', 'description', 'unit', 'metadata']);
        });

        Schema::table('quote_items', function (Blueprint $table) {
            $table->integer('product_id')->unsigned()->change();
        });
    }
};
