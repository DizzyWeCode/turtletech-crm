<?php

namespace Webkul\Product\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Webkul\Product\Repositories\CatalogCategoryRepository;

class CategoryController
{
    public function __construct(protected CatalogCategoryRepository $repository) {}

    public function index()
    {
        return view('catalog::catalog.categories.index', [
            'categories' => $this->repository->all(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $this->repository->create($data);

        return redirect()->route('admin.catalog.categories.index')
            ->with('success', 'Category created.');
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $this->repository->update($data, $id);

        return redirect()->route('admin.catalog.categories.index')
            ->with('success', 'Category updated.');
    }

    public function destroy(int $id)
    {
        $this->repository->delete($id);

        return redirect()->route('admin.catalog.categories.index')
            ->with('success', 'Category removed.');
    }
}
