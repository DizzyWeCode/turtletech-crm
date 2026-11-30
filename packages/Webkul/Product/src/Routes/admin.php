<?php

use Illuminate\Support\Facades\Route;
use Webkul\Product\Http\Controllers\Admin\CatalogProductController;
use Webkul\Product\Http\Controllers\Admin\CategoryController;
use Webkul\Product\Http\Controllers\Admin\ImportController;
use Webkul\Product\Http\Controllers\Admin\QuoteBuilderController;

/**
 * Admin routes are mounted exactly like the Admin package mounts its own: under the
 * configurable admin path, with web + locale + bouncer middleware.
 */
Route::middleware(['web', 'admin_locale', 'user'])
    ->prefix(config('app.admin_path'))
    ->group(function () {
        Route::controller(CatalogProductController::class)->prefix('catalog/products')->group(function () {
            Route::get('', 'index')->name('admin.catalog.products.index');

            Route::get('create', 'create')->name('admin.catalog.products.create');

            Route::post('create', 'store')->name('admin.catalog.products.store');

            Route::get('edit/{id}', 'edit')->name('admin.catalog.products.edit');

            Route::put('edit/{id}', 'update')->name('admin.catalog.products.update');

            Route::delete('{id}', 'destroy')->name('admin.catalog.products.destroy');

            Route::post('mass-destroy', 'massDestroy')->name('admin.catalog.products.mass_delete');
        });

        Route::controller(CategoryController::class)->prefix('catalog/categories')->group(function () {
            Route::get('', 'index')->name('admin.catalog.categories.index');

            Route::post('create', 'store')->name('admin.catalog.categories.store');

            Route::put('edit/{id}', 'update')->name('admin.catalog.categories.update');

            Route::delete('{id}', 'destroy')->name('admin.catalog.categories.destroy');
        });

        Route::controller(ImportController::class)->prefix('catalog/import')->group(function () {
            Route::get('', 'index')->name('admin.catalog.import.index');

            Route::post('', 'store')->name('admin.catalog.import.store');
        });

        Route::controller(QuoteBuilderController::class)->prefix('catalog/quote-builder')->group(function () {
            Route::get('', 'index')->name('admin.catalog.quote_builder.index');

            Route::post('', 'store')->name('admin.catalog.quote_builder.create');
        });
    });
