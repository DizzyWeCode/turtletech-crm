<?php

namespace Webkul\Product\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Product\Contracts\CatalogProduct;
use Webkul\Product\Events\BundleExpanded;
use Webkul\Product\Events\QuoteCreated;
use Webkul\Product\Events\QuoteLineAdded;
use Webkul\Product\Repositories\CatalogProductRepository;
use Webkul\Quote\Repositories\QuoteRepository;

class QuoteService
{
    /**
     * Keys the catalog line machinery owns: `included`/`informational` flip accounting on a
     * line (the QuoteItem saving hook discounts them wholesale) and the remaining keys are
     * internal expansion state. Caller-supplied metadata never carries them.
     *
     * @var array
     */
    public const RESERVED_METADATA_KEYS = ['included', 'informational'];

    public function __construct(
        protected CatalogProductRepository $catalogProductRepository,
        protected QuoteRepository $quoteRepository
    ) {}

    /**
     * Accepts catalog_rows, custom_lines, and legacy items (custom: true for free-form lines).
     * Catalog identifiers: catalog_product_id, id, or sku. All compositions expand.
     */
    public function generateQuote(array $payload)
    {
        return DB::transaction(function () use ($payload) {
            $lines = [];
            $items = array_merge($payload['items'] ?? [], $payload['catalog_rows'] ?? []);

            foreach ($payload['custom_lines'] ?? [] as $custom) {
                $custom['custom'] = true;
                $items[] = $custom;
            }

            Validator::make(
                ['items' => $items, 'lead_id' => $payload['lead_id'] ?? null],
                [
                    'items' => 'required|array|min:1',
                    'items.*' => 'array',
                    'items.*.quantity' => 'nullable|numeric|min:0.01',
                    'items.*.unit_price' => 'nullable|numeric|min:0|max:99999999.9999',
                    'items.*.metadata' => 'nullable|array',
                    'lead_id' => 'nullable|integer|exists:leads,id',
                ]
            )->validate();

            foreach ($items as $item) {
                array_push($lines, ...(($item['custom'] ?? false)
                    ? [$this->customLine($item)]
                    : $this->catalogLines($item)));
            }

            $lead = ($leadId = $payload['lead_id'] ?? null)
                ? app(LeadRepository::class)->findOrFail($leadId)
                : null;

            $total = round(array_sum(array_column($lines, 'total')), 4);
            $quote = $this->quoteRepository->create(array_merge(Arr::only($payload, [
                'subject', 'description', 'user_id', 'person_id', 'expired_at',
                'billing_address', 'shipping_address',
            ]), [
                'person_id' => $payload['person_id'] ?? $lead?->person_id,
                'user_id' => $payload['user_id'] ?? auth()->guard('user')->id() ?? $lead?->user_id,
                'entity_type' => 'quotes',
                'sub_total' => $total,
                'grand_total' => $total,
                'discount_amount' => round(array_sum(array_column($lines, 'discount_amount')), 4),
                'tax_amount' => 0,
                'adjustment_amount' => 0,
                'items' => $lines,
            ]));

            if ($lead) {
                $lead->quotes()->attach($quote->id);
            }

            Event::dispatch(new QuoteCreated($quote, $payload));

            return $quote->refresh();
        });
    }

    /** Unit sell price: custom final price, otherwise base plus nonincluded parts. */
    public function resolveSellPrice(CatalogProduct $product): float
    {
        $total = (float) ($product->price ?? 0);

        if (! $product->price_is_custom) {
            foreach ($product->bundleComponents as $part) {
                if (! $part->included) {
                    $total += (float) ($part->price ?? $part->component->price ?? 0) * max(1, $part->quantity);
                }
            }
        }

        return round($total, 4);
    }

    protected function catalogLines(array $item): array
    {
        // No `product_id` alias: it collides with legacy QuoteItem foreign keys, so a
        // catalog line may only reference its offering through catalog_product_id, id, or sku.
        $identifier = $item['catalog_product_id'] ?? $item['sku'] ?? $item['id'] ?? null;
        $product = $identifier !== null ? $this->catalogProductRepository->findByIdOrSku($identifier) : null;

        if (! $product) {
            throw ValidationException::withMessages(['catalog_rows' => 'Unknown catalog offering.']);
        }

        $product->load('bundleComponents.component');
        $quantity = (float) ($item['quantity'] ?? 1);
        $final = $product->price_is_custom || isset($item['unit_price']);
        $price = (float) ($item['unit_price'] ?? $product->price ?? 0);
        $lines = [];

        if ($product->bundleComponents->isEmpty() || $final || $price > 0) {
            $lines[] = $this->snapshotLine($product, $item, $quantity, $price, false, [
                'price_is_custom' => (bool) $product->price_is_custom,
                'price_overridden' => isset($item['unit_price']),
            ]);
        }

        foreach ($product->bundleComponents as $part) {
            // A final parent price owns the charge; children remain informational, not included by fiat.
            $lines[] = $this->snapshotLine(
                $part->component,
                [],
                $quantity * max(1, $part->quantity),
                (float) ($part->price ?? $part->component->price ?? 0),
                $final || $part->included,
                [
                    'included' => (bool) $part->included,
                    'informational' => $final,
                    'bundle' => ['id' => $product->id, 'sku' => $product->sku],
                    'component_row_id' => $part->id,
                    'row_price' => $part->price,
                    'row_quantity' => max(1, $part->quantity),
                ]
            );
        }

        if ($product->bundleComponents->isNotEmpty()) {
            Event::dispatch(new BundleExpanded($product, $lines));
        }

        return $lines;
    }

    protected function snapshotLine(CatalogProduct $product, array $item, float $quantity, float $price, bool $free, array $metadata): array
    {
        $line = array_merge([
            'sku' => $product->sku,
            'name' => $product->name,
            'description' => $item['description'] ?? $product->description,
            'catalog_product_id' => $product->id,
            'product_id' => null,
            'item_type' => $product->type === 'bundle' ? 'service' : $product->type,
            'unit' => $product->unit,
            'metadata' => array_merge($this->customerMetadata($item), [
                'included' => false,
                'billing_interval' => $product->billing_interval,
                'billing_term_months' => $product->billing_term_months,
                'base_price' => $product->price,
            ], $metadata),
        ], $this->lineTotals($price, $quantity, $free));

        Event::dispatch(new QuoteLineAdded($line, []));

        return $line;
    }

    protected function customLine(array $item): array
    {
        return array_merge([
            'sku' => $item['sku'] ?? null,
            'name' => $item['name'] ?? 'Custom quote line',
            'description' => $item['description'] ?? null,
            'catalog_product_id' => null,
            'product_id' => null,
            'item_type' => 'custom',
            'unit' => $item['unit'] ?? null,
            'metadata' => array_merge($this->customerMetadata($item), ['line_kind' => 'custom']),
        ], $this->lineTotals((float) ($item['unit_price'] ?? 0), (float) ($item['quantity'] ?? 1)));
    }

    /**
     * Caller metadata with the reserved accounting keys removed, so neither a typo nor a
     * forged request can discount a line after the header totals were computed from it.
     */
    protected function customerMetadata(array $item): array
    {
        return Arr::except($item['metadata'] ?? [], self::RESERVED_METADATA_KEYS);
    }

    protected function lineTotals(float $price, float $quantity, bool $free = false): array
    {
        $gross = round($price * $quantity, 4);

        return [
            'quantity' => $quantity,
            'price' => $price,
            'discount_percent' => $free ? 100 : 0,
            'discount_amount' => $free ? $gross : 0,
            'tax_amount' => 0,
            'total' => $free ? 0 : $gross,
        ];
    }
}
