<?php

return [
    // Nested under the existing Products top-level menu so the catalog does not appear as a
    // separate main navigation item.
    [
        'key' => 'products.catalog',
        'name' => 'catalog::app.menu.catalog',
        'route' => 'admin.catalog.products.index',
        'sort' => 7,
        'icon-class' => 'icon-product',
    ], [
        'key' => 'products.catalog.products',
        'name' => 'catalog::app.menu.products', 'icon-class' => '',
        'route' => 'admin.catalog.products.index',
        'sort' => 1,
    ], [
        'key' => 'products.catalog.categories',
        'name' => 'catalog::app.menu.categories', 'icon-class' => '',
        'route' => 'admin.catalog.categories.index',
        'sort' => 2,
    ], [
        'key' => 'products.catalog.import',
        'name' => 'catalog::app.menu.import', 'icon-class' => '',
        'route' => 'admin.catalog.import.index',
        'sort' => 3,
    ], [
        'key' => 'products.catalog.quote_builder',
        'name' => 'catalog::app.menu.quote_builder', 'icon-class' => '',
        'route' => 'admin.catalog.quote_builder.index',
        'sort' => 4,
    ],
];
