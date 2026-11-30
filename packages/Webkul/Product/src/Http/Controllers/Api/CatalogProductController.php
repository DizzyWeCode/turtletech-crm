<?php

namespace Webkul\Product\Http\Controllers\Api;

use Illuminate\Http\Request;
use Webkul\Product\Http\Resources\CatalogProductResource;
use Webkul\Product\Repositories\CatalogProductRepository;

class CatalogProductController
{
    public function __construct(protected CatalogProductRepository $repository) {}

    public function index(Request $request)
    {
        $products = $this->repository->with('bundleComponents.component')->all();

        if ($type = $request->query('type')) {
            $products = $products->where('type', $type);
        }

        if ($search = $request->query('search')) {
            $products = $products->filter(fn ($p) => str_contains(strtolower($p->name), strtolower($search)) || str_contains($p->sku ?? '', $search));
        }

        return CatalogProductResource::collection($products->values());
    }

    public function show(int $product)
    {
        $product = $this->repository->findOrFail($product);

        $product->load('bundleComponents.component');

        return new CatalogProductResource($product);
    }
}
