<?php

namespace Webkul\Product\Contracts;

/**
 * A catalog entry of type `good`, `service`, `bundle` or `subscription`.
 *
 * Goods may be stock-managed; services have infinite inventory; bundles compose other catalog
 * entries through `catalog_bundles`.
 */
interface CatalogProduct {}
