<?php

use Illuminate\Support\Facades\Route;
use Webkul\Product\Http\Controllers\Api\CatalogImportController;
use Webkul\Product\Http\Controllers\Api\CatalogProductController;
use Webkul\Product\Http\Controllers\Api\QuoteFromRequestController;
use Webkul\Product\Http\Middleware\EnsureAdministrator;

/**
 * Sanctum-protected JSON API for integrations that read the catalog and turn lead
 * service requests into quotes.
 */
Route::middleware('auth:sanctum')->prefix('api')->group(function () {
    Route::controller(CatalogProductController::class)->prefix('catalog/products')->group(function () {
        Route::get('', 'index')->name('api.catalog.products.index');

        /** No validation rule set backs `catalog.products.show`; an unregistered middleware
         *  reference here would 500 the endpoint, so the route stays middleware-free. */
        Route::get('{product}', 'show')->name('api.catalog.products.show');
    });

    Route::post('quotes/from-request', [QuoteFromRequestController::class, 'store'])
        ->name('api.quotes.from_request');

    /**
     * Import is limited to administrator accounts — integrations can build quotes, but only
     * operators republish the catalog itself.
     */
    Route::post('catalog/import', [CatalogImportController::class, 'store'])
        ->middleware(EnsureAdministrator::class)
        ->name('api.catalog.import');
});
