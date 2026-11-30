<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Webkul\Product\Importers\WebsiteMappingImporter;
use Webkul\Product\Models\CatalogCategory;
use Webkul\Product\Models\CatalogProduct;
use Webkul\Product\Repositories\CatalogProductRepository;

uses(DatabaseTransactions::class);

function importer(): WebsiteMappingImporter
{
    return app(WebsiteMappingImporter::class);
}

function importedRows(array ...$rows): array
{
    return array_map(fn (array $row) => array_replace([
        'sku' => 'ocity-'.uniqid(), 'name' => 'Imported offering', 'type' => 'service',
    ], $row), $rows);
}

it('creates offerings categories and bundles from rows', function () {
    $component = importedRows(['name' => 'Import component']);
    $parent = importedRows(['sku' => 'bundle-'.uniqid(), 'name' => 'Import bundle', 'category' => 'Managed IT',
        'parts' => [['component_sku' => $component[0]['sku'], 'quantity' => 2, 'included' => false, 'price' => 4.5]]]);

    $result = importer()->import(null, [...$component, ...$parent]);

    $bundle = CatalogProduct::where('sku', $parent[0]['sku'])->sole();
    $row = $bundle->bundleComponents->sole();

    expect($result)->toBe(['created' => 2, 'updated' => 0, 'bundles' => 1, 'categories' => 1])
        ->and($bundle->name)->toBe('Import bundle')
        ->and($row->component_product_id)->toBe(CatalogProduct::where('sku', $component[0]['sku'])->sole()->id)
        ->and($row->quantity)->toBe(2)
        ->and($row->price)->toEqual(4.5)
        ->and($row->included)->toBeFalse();
});

it('merges the rows category into an updated offering instead of narrowing it', function () {
    $existing = app(CatalogProductRepository::class)->create([
        'sku' => 'multi-'.uniqid(), 'name' => 'Multi shelf', 'type' => 'service', 'price' => 5, 'active' => true,
    ]);
    $other = CatalogCategory::create(['name' => 'Legacy shelf', 'slug' => 'legacy-'.uniqid()]);
    $existing->categories()->attach($other->id);

    importer()->import(null, importedRows(['sku' => $existing->sku, 'name' => 'Multi shelf', 'category' => 'Republished shelf']));

    expect($existing->fresh()->categories->pluck('name')->sort()->values()->all())
        ->toBe(collect([$other->fresh()->name, 'Republished shelf'])->sort()->values()->all());
});

it('preserves categories and composition when a revisited row omits them', function () {
    $existing = app(CatalogProductRepository::class)->create([
        'sku' => 'kept-'.uniqid(), 'name' => 'Kept shelf', 'type' => 'service', 'price' => 5, 'active' => true,
    ]);
    $shelf = CatalogCategory::create(['name' => 'Kept category', 'slug' => 'kept-'.uniqid()]);
    $existing->categories()->attach($shelf->id);
    $component = app(CatalogProductRepository::class)->create(['sku' => 'leaf-'.uniqid(), 'name' => 'Kept leaf', 'type' => 'service']);
    app(CatalogProductRepository::class)->update([
        'parts' => [['component_product_id' => $component->id, 'quantity' => 1, 'price' => null, 'included' => false, 'sort' => 0]],
    ], $existing->id);

    importer()->import(null, importedRows(['sku' => $existing->sku, 'name' => 'Kept shelf', 'price' => 6]));

    expect($existing->fresh()->categories->pluck('id')->all())->toBe([$shelf->id])
        ->and($existing->fresh()->price)->toEqual(6)
        ->and($existing->fresh()->bundleComponents->sole()->component_product_id)->toBe($component->id);
});

it('clears compositions through the none marker while untouched rows keep theirs', function () {
    $marked = app(CatalogProductRepository::class)->create([
        'sku' => 'dismantle-'.uniqid(), 'name' => 'Dismantled bundle', 'type' => 'service', 'price' => 5, 'active' => true,
    ]);
    $unchanged = app(CatalogProductRepository::class)->create([
        'sku' => 'kept-bundle-'.uniqid(), 'name' => 'Kept bundle', 'type' => 'service', 'price' => 5, 'active' => true,
    ]);
    $component = app(CatalogProductRepository::class)->create(['sku' => 'leaf-'.uniqid(), 'name' => 'Leaf', 'type' => 'service']);
    foreach ([$marked, $unchanged] as $product) {
        app(CatalogProductRepository::class)->update([
            'parts' => [['component_product_id' => $component->id, 'quantity' => 1, 'price' => null, 'included' => false, 'sort' => 0]],
        ], $product->id);
    }

    importer()->import(null, importedRows(
        ['sku' => $marked->sku, 'name' => 'Dismantled bundle', 'parts' => 'none'],
        ['sku' => $unchanged->sku, 'name' => 'Kept bundle'],
    ));

    expect($marked->fresh()->bundleComponents)->toBeEmpty()
        ->and($unchanged->fresh()->bundleComponents)->not->toBeEmpty();
});

it('rejects invalid billing metadata through the importer instead of failing at the database', function (array $row) {
    $before = CatalogProduct::count();

    expect(fn () => importer()->import(null, importedRows($row)))
        ->toThrow(ValidationException::class);

    expect(CatalogProduct::count())->toBe($before);
})->with([
    'overlong interval' => [['billing_interval' => str_repeat('x', 17)]],
    'zero term' => [['billing_term_months' => 0]],
]);

it('rolls the whole batch back when a later row is invalid', function () {
    $component = importedRows(['name' => 'Batch component']);
    $parent = importedRows(['sku' => 'bundle-'.uniqid(), 'name' => 'Batch bundle', 'category' => 'Atomic shelf',
        'parts' => [['component_sku' => $component[0]['sku']]]]);
    $broken = importedRows(['sku' => 'orphan-'.uniqid(), 'name' => 'Orphan bundle', 'category' => 'Atomic shelf',
        'parts' => [['component_sku' => 'never-imported-'.uniqid()]]]);

    $before = CatalogProduct::count();
    expect(fn () => importer()->import(null, [...$component, ...$parent, ...$broken]))
        ->toThrow(ValidationException::class, 'Unknown component SKU');

    expect(CatalogProduct::count())->toBe($before)
        ->and(CatalogCategory::where('slug', Str::slug('Atomic shelf'))->doesntExist())
        ->toBeTrue();
});
