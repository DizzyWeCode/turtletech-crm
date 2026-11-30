<?php

namespace Webkul\Product\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Product\Contracts\CatalogCategory as CatalogCategoryContract;

class CatalogCategory extends Model implements CatalogCategoryContract
{
    protected $table = 'catalog_categories';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    /**
     * The offerings in this category.
     */
    public function products()
    {
        return $this->belongsToMany(
            CatalogProductProxy::modelClass(),
            'catalog_category_items',
            'catalog_category_id',
            'catalog_product_id'
        );
    }
}
