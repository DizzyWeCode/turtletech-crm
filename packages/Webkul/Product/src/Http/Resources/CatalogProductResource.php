<?php

namespace Webkul\Product\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Webkul\Product\Models\CatalogProduct;
use Webkul\Product\Services\QuoteService;

class CatalogProductResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'type' => $this->type,
            'description' => $this->description,
            'unit' => $this->unit,
            'price' => $this->price,
            'price_is_custom' => (bool) $this->price_is_custom,
            'sell_price' => app(QuoteService::class)->resolveSellPrice($this->resource),
            'parts' => $this->bundleComponents->map(fn ($part) => [
                'component_product_id' => $part->component_product_id,
                'quantity' => $part->quantity,
                'price' => $part->price,
                'included' => (bool) $part->included,
                'sort' => $part->sort,
            ]),
            'billing_interval' => $this->billing_interval,
            'billing_term_months' => $this->billing_term_months,
            'active' => (bool) $this->active,
            'attributes' => Arr::except($this->attributes ?? [], CatalogProduct::STRIPPED_ATTRIBUTE_KEYS),
        ];
    }
}
