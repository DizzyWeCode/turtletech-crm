<?php

namespace Webkul\Product\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Product\Repositories\CatalogProductRepository;
use Webkul\Product\Services\QuoteService;

class QuoteBuilderController
{
    public function __construct(
        protected CatalogProductRepository $catalogProductRepository,
        protected LeadRepository $leadRepository,
        protected QuoteService $quoteService
    ) {}

    public function index()
    {
        $products = $this->catalogProductRepository->getModel()->newQuery()
            ->where('active', true)->with('bundleComponents.component')->orderBy('name')->get();

        /**
         * Mirror the leads datagrid scope so an agent can only build a quote against a lead
         * they are allowed to see. An unrestricted user gets the full list.
         */
        $leads = $this->leadRepository->getModel()->newQuery()
            ->when(
                $authorizedUserIds = bouncer()->getAuthorizedUserIds(),
                fn ($query) => $query->whereIn('user_id', $authorizedUserIds)
            )
            ->orderBy('title')
            ->get();

        return view('catalog::catalog.quote_builder.index', [
            'products' => $products,
            'sellPrices' => $products->mapWithKeys(fn ($product) => [$product->id => $this->quoteService->resolveSellPrice($product)]),
            'leads' => $leads,
        ]);
    }

    public function store(Request $request)
    {
        $leadRule = Rule::exists('leads', 'id');

        if ($authorizedUserIds = bouncer()->getAuthorizedUserIds()) {
            $leadRule->whereIn('user_id', $authorizedUserIds);
        }

        $validator = Validator::make($request->all(), [
            'lead_id' => ['required', 'integer', $leadRule],
            'subject' => 'required|string|max:255',
            'description' => 'nullable|string',
            'catalog_rows' => 'sometimes|array',
            'catalog_rows.*' => 'array:id,quantity,unit_price',
            'catalog_rows.*.id' => ['required', 'integer', Rule::exists('catalog_products', 'id')->where('active', true)],
            'catalog_rows.*.quantity' => 'required|numeric|min:0.01',
            'catalog_rows.*.unit_price' => 'nullable|numeric|min:0|max:99999999.9999',
            'custom_lines' => 'sometimes|array',
            'custom_lines.*' => 'array:name,description,unit,quantity,unit_price',
            'custom_lines.*.name' => 'required|string|max:255',
            'custom_lines.*.description' => 'nullable|string',
            'custom_lines.*.unit' => 'nullable|string|max:32',
            'custom_lines.*.quantity' => 'required|numeric|min:0.01',
            'custom_lines.*.unit_price' => 'required|numeric|min:0|max:99999999.9999',
        ]);
        $validator->after(function ($validator) use ($request) {
            if (! $request->input('catalog_rows') && ! $request->input('custom_lines')) {
                $validator->errors()->add('catalog_rows', 'Add at least one catalog offering or custom line.');
            }
        });

        $data = $validator->validate();
        $quote = $this->quoteService->generateQuote($data);
        $redirect = ! empty($data['lead_id'])
            ? redirect()->route('admin.leads.view', $data['lead_id'])
            : redirect()->route('admin.catalog.quote_builder.index');

        return $redirect->with('success', "Quote #{$quote->id} generated from the catalog.");
    }
}
