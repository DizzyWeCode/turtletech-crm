<?php

namespace Webkul\Product\Providers;

use Webkul\Core\Providers\BaseModuleServiceProvider;
use Webkul\Product\Models\CatalogBundle;
use Webkul\Product\Models\CatalogCategory;
use Webkul\Product\Models\CatalogCategoryItem;
use Webkul\Product\Models\CatalogProduct;
use Webkul\Product\Models\Product;
use Webkul\Product\Models\ProductInventory;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        Product::class,
        ProductInventory::class,
        CatalogProduct::class,
        CatalogCategory::class,
        CatalogCategoryItem::class,
        CatalogBundle::class,
    ];
}
