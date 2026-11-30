<?php

namespace Webkul\Product\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Product\Contracts\CatalogBundle as CatalogBundleContract;

class CatalogBundle extends Model implements CatalogBundleContract
{
    protected $table = 'catalog_bundles';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'product_id',
        'component_product_id',
        'quantity',
        'price',
        'included',
        'sort',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'price' => 'decimal:4',
        'included' => 'boolean',
        'sort' => 'integer',
    ];

    /**
     * The bundle (parent) offering.
     */
    public function bundle()
    {
        return $this->belongsTo(CatalogProductProxy::modelClass(), 'product_id');
    }

    /**
     * The component offering.
     */
    public function component()
    {
        return $this->belongsTo(CatalogProductProxy::modelClass(), 'component_product_id');
    }
}
