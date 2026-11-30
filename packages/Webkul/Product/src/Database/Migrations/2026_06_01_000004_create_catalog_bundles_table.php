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
        Schema::create('catalog_bundles', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('product_id')->index();
            $table->unsignedInteger('component_product_id')->index();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'component_product_id'], 'catalog_bundles_unique');

            $table->foreign('product_id')
                ->references('id')->on('catalog_products')
                ->onDelete('cascade');

            $table->foreign('component_product_id')
                ->references('id')->on('catalog_products')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catalog_bundles');
    }
};
