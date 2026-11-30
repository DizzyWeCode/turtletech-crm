<?php

namespace Webkul\Product\Http\Controllers\Api;

use Illuminate\Http\Request;
use Webkul\Product\Services\QuoteService;

class QuoteFromRequestController
{
    public function __construct(protected QuoteService $quoteService) {}

    public function store(Request $request)
    {
        $data = $request->validate([
            'lead_id' => 'nullable|integer|exists:leads,id',
            'subject' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'expand_bundles' => 'boolean',
            'items' => 'required_without_all:catalog_rows,custom_lines|array|min:1',
            'items.*' => 'array',
            'catalog_rows' => 'required_without_all:items,custom_lines|array',
            'catalog_rows.*' => 'array',
            'custom_lines' => 'required_without_all:items,catalog_rows|array',
            'custom_lines.*' => 'array',
            'items.*.catalog_product_id' => 'nullable|integer',
            'items.*.id' => 'nullable|integer',
            'items.*.sku' => 'nullable|string',
            'items.*.custom' => 'boolean',
            'items.*.quantity' => 'nullable|numeric|min:0.01',
            'items.*.unit_price' => 'nullable|numeric|min:0|max:99999999.9999',
            'items.*.name' => 'nullable|string',
            'items.*.description' => 'nullable|string',
            'items.*.unit' => 'nullable|string',
            'items.*.options' => 'nullable|array',
            'items.*.metadata' => 'nullable|array',
            'catalog_rows.*.catalog_product_id' => 'nullable|integer',
            'catalog_rows.*.id' => 'nullable|integer',
            'catalog_rows.*.sku' => 'nullable|string',
            'catalog_rows.*.quantity' => 'nullable|numeric|min:0.01',
            'catalog_rows.*.unit_price' => 'nullable|numeric|min:0|max:99999999.9999',
            'catalog_rows.*.name' => 'nullable|string',
            'catalog_rows.*.description' => 'nullable|string',
            'catalog_rows.*.unit' => 'nullable|string',
            'catalog_rows.*.metadata' => 'nullable|array',
            'custom_lines.*.quantity' => 'nullable|numeric|min:0.01',
            'custom_lines.*.unit_price' => 'nullable|numeric|min:0|max:99999999.9999',
            'custom_lines.*.name' => 'nullable|string',
            'custom_lines.*.description' => 'nullable|string',
            'custom_lines.*.unit' => 'nullable|string',
            'custom_lines.*.metadata' => 'nullable|array',
            // Guards the removed alias: legacy senders must get a 422 instead of a
            // silently-ignored product_id, and validated() would otherwise strip the
            // whole line (or error late) when no rule matched the field.
            'items.*.product_id' => 'prohibited',
            'catalog_rows.*.product_id' => 'prohibited',
            'custom_lines.*.product_id' => 'prohibited',
        ]);

        $quote = $this->quoteService->generateQuote($data);

        return response()->json([
            'data' => [
                'quote_id' => $quote->id,
                'subject' => $quote->subject,
                'sub_total' => $quote->sub_total,
                'grand_total' => $quote->grand_total,
                'items' => $quote->items->map(fn ($item) => [
                    'id' => $item->id,
                    'sku' => $item->sku,
                    'name' => $item->name,
                    'item_type' => $item->item_type,
                    'catalog_product_id' => $item->catalog_product_id,
                    'quantity' => $item->quantity,
                    'price' => $item->price,
                    'discount_amount' => $item->discount_amount,
                    'discount_percent' => $item->discount_percent,
                    'total' => $item->total,
                    'metadata' => $item->metadata,
                ]),
            ],
        ], 201);
    }
}
