<?php

namespace Webkul\Product\Repositories;

use Webkul\Quote\Repositories\QuoteItemRepository as BaseQuoteItemRepository;

/**
 * Quote line storage relaxed for the catalog flow.
 *
 * The core repository derives `sku` and `name` from the legacy `products` table and refuses
 * lines without a `product_id`. Catalog snapshot lines and custom lines are first-class here:
 * they carry their name, description, unit and metadata from the resolved catalog entry (or the
 * free-form request) and never need a legacy product record.
 *
 * {@inheritdoc}
 */
class QuoteItemRepository extends BaseQuoteItemRepository
{
    /**
     * Resolve through the core quote-item contract: ModuleServiceProvider re-registeres it
     * against the extended model via Concord, so the container alias makes lines with
     * snapshot fields (including `metadata`) durable. Resolving the package-local contract
     * would fail — Concord never registers it, and interfaces are not instantiable.
     */
    public function model(): string
    {
        return 'Webkul\Quote\Contracts\QuoteItem';
    }

    /**
     * Create a quote line.
     *
     * Lines that reference a legacy product keep the core behavior; everything else — catalog
     * snapshot lines and custom lines — is stored exactly as supplied.
     *
     * @return mixed
     */
    public function create(array $data)
    {
        if (empty($data['product_id'])) {
            return $this->model::create(array_merge($data, [
                'item_type' => $data['item_type'] ?? 'custom',
            ]));
        }

        return parent::create($data);
    }

    /**
     * Update a quote line.
     *
     * Snapshot lines keep their stored `sku` and `name`; a later catalog edit must never rewrite
     * an already issued line.
     *
     * @return mixed
     */
    public function update(array $data, $id, $attribute = 'id')
    {
        $quoteItem = $this->findOrFail($id);
        $data = array_merge(['product_id' => $quoteItem->product_id], $data);

        if (empty($data['product_id'])) {
            $quoteItem->fill($data)->save();

            return $quoteItem;
        }

        return parent::update($data, $id, $attribute);
    }
}
