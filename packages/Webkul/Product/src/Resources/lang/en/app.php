<?php

return [
    'menu' => [
        'catalog' => 'Product Catalog',
        'products' => 'Catalog offerings',
        'categories' => 'Catalog categories',
        'import' => 'Catalog import',
        'quote_builder' => 'Quote builder',
    ],

    'products' => [
        'create' => [
            'title' => 'Create catalog offering',
        ],

        'edit' => [
            'title' => 'Edit catalog offering',
        ],

        'general' => 'General',
        'settings' => 'Settings',
        'parts' => 'Parts',
        'parts-help' => 'Choose active offerings without parts. Leave the row price blank to use the offering\'s price. Included parts do not add to the price.',
        'add-part' => 'Add sub-item',
        'save-btn' => 'Save offering',
        'cancel-btn' => 'Cancel',
        'errors-title' => 'Please correct the following errors.',

        'fields' => [
            'sku' => 'SKU',
            'name' => 'Name',
            'unit' => 'Unit',
            'price' => 'Base price',
            'type' => 'Type',
            'description' => 'Description',
            'billing-interval' => 'Billing interval',
            'billing-interval-placeholder' => 'monthly / annual',
            'billing-term' => 'Billing term (months)',
            'categories' => 'Categories',
            'categories-help' => 'Select every category this offering belongs to.',
            'categories-empty' => 'No categories yet.',
            'active' => 'Active',
            'price-is-custom' => 'Custom price (override rollup)',
            'sell-price' => 'Sell price',
            'sell-price-help' => 'Base price plus non-included parts, calculated automatically.',
        ],

        'types' => [
            'good' => 'Good',
            'service' => 'Service',
            'subscription' => 'Subscription',
        ],

        'part' => [
            'title' => 'Sub-item',
            'offering' => 'Offering',
            'offering-placeholder' => 'Select offering',
            'unavailable-offering' => 'Unavailable offering #:id — select another',
            'quantity' => 'Quantity',
            'row-price' => 'Row unit price (optional)',
            'row-price-placeholder' => 'Offering price',
            'pricing' => 'Part pricing',
            'added-to-price' => 'Added to price',
            'included' => 'Included',
            'move-up' => 'Move part up',
            'move-down' => 'Move part down',
            'remove' => 'Remove',
        ],
    ],
];
