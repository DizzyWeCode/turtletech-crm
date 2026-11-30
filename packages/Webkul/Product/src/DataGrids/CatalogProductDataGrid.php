<?php

namespace Webkul\Product\DataGrids;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Webkul\DataGrid\DataGrid;

class CatalogProductDataGrid extends DataGrid
{
    protected $primaryColumn = 'id';

    /**
     * Return the builder rather than stashing it: `DataGrid::prepare()` assigns
     * `setQueryBuilder()`'s return value, so a null return wipes the builder
     * and the grid crashes on its initial `orderBy` with a 500.
     */
    public function prepareQueryBuilder(): Builder
    {
        $queryBuilder = DB::table('catalog_products')
            ->select('id', 'sku', 'name', 'type', 'price', 'unit', 'active', 'created_at');

        $this->addFilter('id', 'id');
        $this->addFilter('sku', 'sku');
        $this->addFilter('name', 'name');
        $this->addFilter('type', 'type');
        $this->addFilter('active', 'active');

        return $queryBuilder;
    }

    public function prepareColumns()
    {
        $this->addColumn([
            'index' => 'id',
            'label' => 'ID',
            'type' => 'integer',
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'sku',
            'label' => 'SKU',
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
        ]);

        $this->addColumn([
            'index' => 'name',
            'label' => 'Name',
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
        ]);

        $this->addColumn([
            'index' => 'type',
            'label' => 'Type',
            'type' => 'string',
            'sortable' => true,
            'filterable' => true,
        ]);

        $this->addColumn([
            'index' => 'price',
            'label' => 'Price',
            'type' => 'float',
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'unit',
            'label' => 'Unit',
            'type' => 'string',
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'active',
            'label' => 'Active',
            'type' => 'boolean',
            'sortable' => true,
            'filterable' => true,
        ]);
    }

    public function prepareActions()
    {
        $this->addAction([
            'icon' => 'icon-edit',
            'title' => trans('admin::app.datagrid.edit'),
            'method' => 'GET',
            'url' => function ($row) {
                return route('admin.catalog.products.edit', $row->id);
            },
        ]);

        $this->addAction([
            'icon' => 'icon-delete',
            'title' => trans('admin::app.datagrid.delete'),
            'method' => 'DELETE',
            'url' => function ($row) {
                return route('admin.catalog.products.destroy', $row->id);
            },
        ]);
    }

    public function prepareMassActions()
    {
        $this->addMassAction([
            'icon' => 'icon-delete',
            'title' => trans('admin::app.datagrid.delete'),
            'method' => 'POST',
            'url' => route('admin.catalog.products.mass_delete'),
            'type' => 'delete',
        ]);
    }
}
