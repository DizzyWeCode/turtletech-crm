<?php

namespace Webkul\Product\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Product\Contracts\CatalogProduct as CatalogProductContract;

class CatalogProduct extends Model implements CatalogProductContract
{
    protected $table = 'catalog_products';

    /**
     * Offer types.
     *
     * `good`         - optionally stock-managed tangible item.
     * `service`      - non-stock labor or outcome (infinite inventory).

     * `subscription` - recurring offering billed at `billing_interval`.
     */
    public const TYPES = ['good', 'service', 'subscription'];

    /**
     * Legacy pricing keys that belong in dedicated columns, not the free-form attribute bag.
     * Shared by the repository (write path) and the API resource (read path) so a legacy
     * payload cannot leak through either end.
     *
     * @var array<int, string>
     */
    public const STRIPPED_ATTRIBUTE_KEYS = [
        'pricing',
        'pricing_model',
        'seats',
        'sla',
        'setup_fee',
        'setup_fee_cents',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'sku',
        'name',
        'type',
        'description',
        'attributes',
        'unit',
        'price',
        'price_is_custom',
        'billing_interval',
        'billing_term_months',
        'active',
    ];

    protected $casts = [
        'attributes' => 'array',
        'active' => 'boolean',
        'price' => 'decimal:4',
        'price_is_custom' => 'boolean',
        'billing_term_months' => 'integer',
    ];

    /**
     * The categories this offering belongs to.
     */
    public function categories()
    {
        return $this->belongsToMany(
            CatalogCategoryProxy::modelClass(),
            'catalog_category_items',
            'catalog_product_id',
            'catalog_category_id'
        );
    }

    /**
     * The bundle rows where this product is the parent bundle.
     */
    public function bundleComponents()
    {
        return $this->hasMany(CatalogBundleProxy::modelClass(), 'product_id')->orderBy('sort');
    }

    /**
     * Direct catalog entry components of this bundle.
     */
    public function components()
    {
        return $this->belongsToMany(
            self::class,
            'catalog_bundles',
            'product_id',
            'component_product_id'
        )->withPivot('id', 'quantity', 'price', 'included', 'sort')
            ->orderBy('catalog_bundles.sort');
    }

    /**
     * The bundle rows where this product is a component.
     */
    public function usedInBundles()
    {
        return $this->belongsToMany(
            self::class,
            'catalog_bundles',
            'component_product_id',
            'product_id'
        )->withPivot('quantity', 'price', 'included', 'sort');
    }

    /**
     * Whether this offering represents recurring billing.
     */
    public function getIsRecurringAttribute(): bool
    {
        return $this->type === 'subscription';
    }
}
