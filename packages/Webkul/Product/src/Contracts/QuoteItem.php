<?php

namespace Webkul\Product\Contracts;

use Webkul\Quote\Contracts\QuoteItem as QuoteItemContract;

/**
 * A quote line extended with the catalog snapshot columns (`catalog_product_id`, `item_type`,
 * `description`, `unit`, `metadata`). Extending the core contract keeps every existing quote
 * flow type-safe while letting custom and catalog snapshot lines persist their full terms.
 */
interface QuoteItem extends QuoteItemContract {}
