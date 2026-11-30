<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('catalog_category_items', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('catalog_category_id');
            $table->unsignedInteger('catalog_product_id');
            $table->timestamps();

            $table->unique(['catalog_category_id', 'catalog_product_id'], 'catalog_category_items_unique');

            $table->foreign('catalog_category_id')
                ->references('id')->on('catalog_categories')
                ->onDelete('cascade');

            $table->foreign('catalog_product_id')
                ->references('id')->on('catalog_products')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catalog_category_items');
    }
};
