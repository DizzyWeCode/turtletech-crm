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
        Schema::create('catalog_products', function (Blueprint $table) {
            $table->increments('id');
            $table->string('sku')->unique()->nullable();
            $table->string('name');
            $table->string('type')->default('service')->index();
            $table->text('description')->nullable();
            $table->json('attributes')->nullable();
            $table->string('unit', 32)->nullable();
            $table->decimal('price', 12, 4)->nullable();
            $table->string('billing_interval', 16)->nullable();
            $table->unsignedInteger('billing_term_months')->nullable();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catalog_products');
    }
};
