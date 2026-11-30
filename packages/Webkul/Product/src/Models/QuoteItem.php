<?php

namespace Webkul\Product\Models;

use Webkul\Product\Contracts\QuoteItem as QuoteItemContract;
use Webkul\Quote\Models\QuoteItem as BaseQuoteItem;

class QuoteItem extends BaseQuoteItem implements QuoteItemContract
{
    /**
     * The core fillable set preserved, extended with the catalog snapshot columns added by the
     * Product migration: custom lines are not tied to a product and catalog lines keep
     * the terms they were quoted with.
     *
     * @var array
     */
    protected $fillable = [
        'sku',
        'name',
        'quantity',
        'price',
        'coupon_code',
        'discount_percent',
        'discount_amount',
        'tax_percent',
        'tax_amount',
        'total',
        'product_id',
        'quote_id',
        'catalog_product_id',
        'item_type',
        'description',
        'unit',
        'metadata',
    ];

    /**
     * @var array
     */
    protected $casts = [
        'metadata' => 'json',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $item) {
            $included = data_get($item->metadata, 'included');
            $informational = data_get($item->metadata, 'informational');

            if (! ($included || $informational)) {
                return;
            }

            /**
             * Only lines the catalog service expanded may be discounted wholesale: their
             * metadata always carries the bundle expansion markers. A row built outside
             * `QuoteService` —through the core quote flows, which pass raw item arrays—
             * that carries only these flags is not trusted, so its charged totals stand
             * and the header stays consistent with its lines.
             */
            if (! (data_get($item->metadata, 'bundle') || data_get($item->metadata, 'component_row_id'))) {
                return;
            }

            $item->discount_percent = 100;
            $item->discount_amount = round($item->price * $item->quantity, 4);
        });
    }
}
