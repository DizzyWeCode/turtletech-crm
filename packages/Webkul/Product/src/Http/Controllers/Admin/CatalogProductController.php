<?php

namespace Webkul\Product\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Webkul\Product\DataGrids\CatalogProductDataGrid;
use Webkul\Product\Repositories\CatalogCategoryRepository;
use Webkul\Product\Repositories\CatalogProductRepository;
use Webkul\Product\Services\QuoteService;

class CatalogProductController
{
    public function __construct(
        protected CatalogProductRepository $repository,
        protected QuoteService $quoteService
    ) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            return datagrid(CatalogProductDataGrid::class)->process();
        }

        return view('catalog::catalog.products.index');
    }

    public function create()
    {
        return view('catalog::catalog.products.create', $this->formData());
    }

    public function store(Request $request)
    {
        $product = $this->repository->create($this->validatedData($request));

        return redirect()->route('admin.catalog.products.index')
            ->with('success', "Catalog offering \"{$product->name}\" created.");
    }

    public function edit(int $id)
    {
        $product = $this->repository->findOrFail($id);
        $product->load('categories', 'bundleComponents.component');

        return view('catalog::catalog.products.edit', $this->formData($product));
    }

    public function update(Request $request, int $id)
    {
        $this->repository->findOrFail($id);
        $this->repository->update($this->validatedData($request, $id), $id);

        return redirect()->route('admin.catalog.products.index')
            ->with('success', 'Catalog offering updated.');
    }

    protected function formData($product = null): array
    {
        return [
            'product' => $product,
            'sellPrice' => $product ? $this->quoteService->resolveSellPrice($product) : 0,
            'categories' => app(CatalogCategoryRepository::class)->all(),
            'offerings' => $this->repository->getModel()->newQuery()->where('active', true)
                ->whereDoesntHave('bundleComponents')
                ->when($product, fn ($query) => $query->where('id', '!=', $product->id))
                ->orderBy('name')->get(),
        ];
    }

    protected function validatedData(Request $request, ?int $id = null): array
    {
        $validator = Validator::make($request->all(), [
            'sku' => ['nullable', 'string', 'max:64', Rule::unique('catalog_products', 'sku')->ignore($id)],
            'name' => 'required|string|max:255',
            'type' => 'required|in:good,service,subscription',
            'description' => 'nullable|string',
            'unit' => 'nullable|string|max:32',
            'price' => 'nullable|numeric|min:0|max:99999999.9999',
            'price_is_custom' => 'sometimes|boolean',
            'billing_interval' => 'exclude_unless:type,subscription|nullable|string|max:16',
            'billing_term_months' => 'exclude_unless:type,subscription|nullable|integer|min:1',
            'active' => 'sometimes|boolean',
            'categories' => 'sometimes|array',
            'categories.*' => 'integer|distinct|exists:catalog_categories,id',
            'parts' => 'sometimes|array',
            'parts.*' => 'array:component_product_id,quantity,price,included,sort',
            'parts.*.component_product_id' => ['required', 'integer', 'distinct', Rule::exists('catalog_products', 'id')->where('active', true)],
            'parts.*.quantity' => 'required|integer|min:1',
            'parts.*.price' => 'nullable|numeric|min:0|max:99999999.9999',
            'parts.*.included' => 'required|boolean',
            'parts.*.sort' => 'required|integer|min:0',
        ]);

        $validator->after(function ($validator) use ($request, $id) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $parts = $request->input('parts', []);

            if ($parts && $id && $this->repository->findOrFail($id)->usedInBundles()->exists()) {
                $validator->errors()->add('parts', 'An offering used as a part cannot itself contain parts.');
            }

            foreach ($parts as $index => $part) {
                $child = $this->repository->find($part['component_product_id']);

                if ($child->id == $id || $child->bundleComponents()->exists()) {
                    $validator->errors()->add("parts.$index.component_product_id", 'Select another offering without parts; an offering cannot include itself.');
                }
            }
        });

        $data = $validator->validate();
        $data['parts'] = $data['parts'] ?? [];
        $data['categories'] = $data['categories'] ?? [];
        $data['active'] = $request->boolean('active');
        $data['price_is_custom'] = count($data['parts']) > 0 && $request->boolean('price_is_custom');
        $data['billing_interval'] = $data['billing_interval'] ?? null;
        $data['billing_term_months'] = $data['billing_term_months'] ?? null;

        return $data;
    }

    public function destroy(int $id)
    {
        $this->repository->delete($id);

        return redirect()->route('admin.catalog.products.index')->with('success', 'Catalog offering removed.');
    }

    public function massDestroy(Request $request)
    {
        foreach ($request->input('indices', []) as $id) {
            $this->repository->delete($id);
        }

        return redirect()->route('admin.catalog.products.index')->with('success', 'Catalog offerings removed.');
    }
}
