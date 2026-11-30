<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('normalizes legacy bundle types and adds relational defaults without losing composition data', function () {
    // DDL must never run on the suite's transactional application connection.
    $original = DB::getDefaultConnection();
    config(['database.connections.catalog_migration_test' => [
        'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
    ]]);
    DB::setDefaultConnection('catalog_migration_test');

    try {
        $products = require base_path('packages/Webkul/Product/src/Database/Migrations/2026_06_01_000002_create_catalog_products_table.php');
        $bundles = require base_path('packages/Webkul/Product/src/Database/Migrations/2026_06_01_000004_create_catalog_bundles_table.php');
        $migration = require base_path('packages/Webkul/Product/src/Database/Migrations/2026_06_02_000001_add_relational_catalog_pricing.php');
        $products->up();
        $bundles->up();
        $parent = DB::table('catalog_products')->insertGetId(['name' => 'Legacy bundle', 'type' => 'bundle', 'price' => 25, 'attributes' => json_encode(['pricing' => ['legacy' => true]])]);
        $child = DB::table('catalog_products')->insertGetId(['name' => 'Child', 'type' => 'good', 'price' => 10]);
        $subscription = DB::table('catalog_products')->insertGetId(['name' => 'Plan', 'type' => 'subscription', 'billing_interval' => 'monthly', 'billing_term_months' => 12]);
        $row = DB::table('catalog_bundles')->insertGetId(['product_id' => $parent, 'component_product_id' => $child, 'quantity' => 3, 'sort' => 2]);
        $migration->up();

        expect(DB::table('catalog_products')->find($parent)->type)->toBe('service')
            ->and(DB::table('catalog_products')->find($child)->type)->toBe('good')
            ->and(DB::table('catalog_products')->find($subscription)->type)->toBe('subscription')
            ->and(DB::table('catalog_products')->find($subscription)->billing_term_months)->toBe(12)
            ->and((bool) DB::table('catalog_products')->find($parent)->price_is_custom)->toBeFalse()
            ->and(json_decode(DB::table('catalog_products')->find($parent)->attributes, true))->toBe(['pricing' => ['legacy' => true]])
            ->and(DB::table('catalog_bundles')->find($row)->quantity)->toBe(3)
            ->and(DB::table('catalog_bundles')->find($row)->sort)->toBe(2)
            ->and(DB::table('catalog_bundles')->find($row)->price)->toBeNull()
            ->and((bool) DB::table('catalog_bundles')->find($row)->included)->toBeFalse();

        $migration->down();
        expect(Schema::hasColumn('catalog_products', 'price_is_custom'))->toBeFalse()
            ->and(Schema::hasColumn('catalog_bundles', 'price'))->toBeFalse()
            ->and(Schema::hasColumn('catalog_bundles', 'included'))->toBeFalse()
            ->and(DB::table('catalog_bundles')->count())->toBe(1)
            ->and(DB::table('catalog_products')->find($parent)->type)->toBe('service');
        $migration->up();
        expect(Schema::hasColumn('catalog_products', 'price_is_custom'))->toBeTrue();
    } finally {
        DB::setDefaultConnection($original);
        DB::purge('catalog_migration_test');
    }
});
