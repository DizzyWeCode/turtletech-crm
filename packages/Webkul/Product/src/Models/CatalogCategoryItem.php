<?php

namespace Webkul\Product\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Product\Contracts\CatalogCategoryItem as CatalogCategoryItemContract;

class CatalogCategoryItem extends Model implements CatalogCategoryItemContract
{
    protected $table = 'catalog_category_items';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'catalog_category_id',
        'catalog_product_id',
    ];
}
