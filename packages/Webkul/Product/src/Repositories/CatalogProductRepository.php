<?php

namespace Webkul\Product\Repositories;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Webkul\Core\Eloquent\Repository;
use Webkul\Product\Contracts\CatalogProduct;
use Webkul\Product\Models\CatalogProduct as CatalogProductModel;

class CatalogProductRepository extends Repository
{
    protected $fieldSearchable = ['sku', 'name', 'type', 'description', 'active'];

    public function model(): string
    {
        return CatalogProduct::class;
    }

    public function create(array $attributes)
    {
        return DB::transaction(function () use ($attributes) {
            $this->lockCompositionGraph();
            $product = parent::create($this->extractProductAttributes($attributes));
            $product->categories()->sync($this->extractCategoryIds($attributes));
            $this->syncBundleComponents($product, $attributes['parts'] ?? $attributes['bundle_components'] ?? []);

            return $product;
        });
    }

    public function update(array $attributes, $id)
    {
        return DB::transaction(function () use ($attributes, $id) {
            $this->lockCompositionGraph();
            $product = parent::update($this->extractProductAttributes($attributes), $id);

            if (Arr::has($attributes, 'categories')) {
                $product->categories()->sync($this->extractCategoryIds($attributes));
            }

            if (Arr::has($attributes, 'parts') || Arr::has($attributes, 'bundle_components')) {
                $this->syncBundleComponents($product, $attributes['parts'] ?? $attributes['bundle_components'] ?? []);
            }

            return $product;
        });
    }

    /**
     * Serialize graph edits so concurrent writes cannot introduce a second level.
     */
    protected function lockCompositionGraph(): void
    {
        $this->model->newQuery()->orderBy('id')->lockForUpdate()->get(['id']);
    }

    /**
     * Parts: component_product_id, quantity, nullable price, included, sort.
     * Legacy bundle_components use the same defaults (price null, included false).
     */
    public function syncBundleComponents($product, array $components): void
    {
        DB::transaction(function () use ($product, $components) {
            $this->lockCompositionGraph();
            Validator::make(['parts' => $components], [
                'parts' => 'array',
                'parts.*' => 'array',
                'parts.*.component_product_id' => 'required|integer|distinct|exists:catalog_products,id',
                'parts.*.quantity' => 'sometimes|integer',
                'parts.*.price' => 'nullable|numeric|min:0|max:99999999.9999',
                'parts.*.included' => 'sometimes|boolean',
                'parts.*.sort' => 'sometimes|integer|min:0',
            ])->validate();

            if ($components && $product->usedInBundles()->exists()) {
                throw ValidationException::withMessages(['parts' => 'A component cannot itself contain parts.']);
            }

            foreach ($components as $component) {
                $child = $this->find($component['component_product_id']);

                if ($child->id == $product->id || $child->bundleComponents()->exists()) {
                    throw ValidationException::withMessages(['parts' => 'Parts cannot reference the parent or another composition.']);
                }
            }

            $product->bundleComponents()->delete();

            foreach ($components as $index => $component) {
                $product->bundleComponents()->create([
                    'component_product_id' => $component['component_product_id'],
                    'quantity' => max(1, (int) ($component['quantity'] ?? 1)),
                    'price' => $component['price'] ?? null,
                    'included' => $component['included'] ?? false,
                    'sort' => $component['sort'] ?? $index,
                ]);
            }

            $product->unsetRelation('bundleComponents');
            $product->unsetRelation('components');
        });
    }

    /**
     * Resolve a catalog offering by identifier. Exact SKU match always wins: an
     * all-digit SKU (e.g. "12345") is legal and must not be mistaken for a primary
     * key. When no SKU matches, a purely numeric identifier falls back to an ID lookup.
     */
    public function findByIdOrSku(string|int $identifier)
    {
        if ($product = $this->findOneWhere(['sku' => (string) $identifier])) {
            return $product;
        }

        return ctype_digit((string) $identifier) ? $this->find((int) $identifier) : null;
    }

    protected function extractProductAttributes(array $attributes): array
    {
        if (($attributes['type'] ?? null) === 'bundle') {
            $attributes['type'] = 'service';
        }

        Validator::make($attributes, [
            'type' => 'sometimes|in:good,service,subscription',
            'price' => 'nullable|numeric|min:0|max:99999999.9999',
            'price_is_custom' => 'sometimes|boolean',
            'billing_interval' => 'nullable|string|max:16',
            'billing_term_months' => 'nullable|integer|min:1',
            'parts' => 'sometimes|array',
            'bundle_components' => 'sometimes|array',
            'attributes' => 'nullable|array',
        ])->validate();

        if (isset($attributes['attributes'])) {
            $attributes['attributes'] = Arr::except($attributes['attributes'], CatalogProductModel::STRIPPED_ATTRIBUTE_KEYS);
        }

        return Arr::only($attributes, [
            'sku', 'name', 'type', 'description', 'attributes', 'unit', 'price',
            'price_is_custom', 'billing_interval', 'billing_term_months', 'active',
        ]);
    }

    protected function extractCategoryIds(array $attributes): array
    {
        return collect(Arr::get($attributes, 'categories', []))
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)->unique()->values()->all();
    }
}
