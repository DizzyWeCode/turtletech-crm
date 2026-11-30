<?php

return [
    // ACL keys placed under products.* so catalog permissions appear alongside Products.
    [
        'key' => 'products.catalog',
        'name' => 'catalog::app.acl.catalog',
        'route' => 'admin.catalog.products.index',
        'sort' => 1,
    ], [
        'key' => 'products.catalog.products',
        'name' => 'catalog::app.acl.products',
        'route' => 'admin.catalog.products.index',
        'sort' => 1,
    ], [
        'key' => 'products.catalog.products.create',
        'name' => 'admin::app.acl.create',
        'route' => ['admin.catalog.products.create', 'admin.catalog.products.store'],
        'sort' => 1,
    ], [
        'key' => 'products.catalog.products.edit',
        'name' => 'admin::app.acl.edit',
        'route' => ['admin.catalog.products.edit', 'admin.catalog.products.update'],
        'sort' => 2,
    ], [
        'key' => 'products.catalog.products.delete',
        'name' => 'admin::app.acl.delete',
        'route' => ['admin.catalog.products.destroy', 'admin.catalog.products.mass_delete'],
        'sort' => 3,
    ], [
        'key' => 'products.catalog.categories',
        'name' => 'catalog::app.acl.categories',
        'route' => 'admin.catalog.categories.index',
        'sort' => 2,
    ], [
        'key' => 'products.catalog.categories.create',
        'name' => 'admin::app.acl.create',
        'route' => ['admin.catalog.categories.create', 'admin.catalog.categories.store'],
        'sort' => 1,
    ], [
        'key' => 'products.catalog.categories.edit',
        'name' => 'admin::app.acl.edit',
        'route' => ['admin.catalog.categories.edit', 'admin.catalog.categories.update'],
        'sort' => 2,
    ], [
        'key' => 'products.catalog.categories.delete',
        'name' => 'catalog::app.acl.delete',
        'route' => 'admin.catalog.categories.destroy',
        'sort' => 3,
    ], [
        'key' => 'products.catalog.import',
        'name' => 'catalog::app.acl.import',
        'route' => ['admin.catalog.import.index', 'admin.catalog.import.store'],
        'sort' => 3,
    ], [
        'key' => 'products.catalog.quote_builder',
        'name' => 'catalog::app.acl.quote_builder',
        'route' => ['admin.catalog.quote_builder.index', 'admin.catalog.quote_builder.create'],
        'sort' => 4,
    ],
];
