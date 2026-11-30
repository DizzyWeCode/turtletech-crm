<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Webkul\Product\Models\CatalogProduct;
use Webkul\Product\Repositories\CatalogProductRepository;
use Webkul\Product\Services\QuoteService;
use Webkul\Quote\Models\Quote;

uses(DatabaseTransactions::class);

function apiOffering(array $attributes = []): CatalogProduct
{
    return app(CatalogProductRepository::class)->create(array_replace([
        'sku' => 'api-'.uniqid(), 'name' => 'API offering', 'type' => 'service',
        'price' => 10, 'active' => true,
    ], $attributes));
}

function apiParts(CatalogProduct $parent, CatalogProduct $child): void
{
    app(CatalogProductRepository::class)->update([
        'parts' => [['component_product_id' => $child->id, 'quantity' => 1, 'price' => null, 'included' => false, 'sort' => 0]],
    ], $parent->id);
}

beforeEach(function () {
    actingAsSanctumAuthenticatedAdmin();
});

it('returns 404 for an unknown catalog product instead of a server error', function () {
    $this->getJson(route('api.catalog.products.show', 2147483647))->assertNotFound();
});

it('serializes composition parts through eager loading without per-product part queries', function () {
    $children = collect(range(1, 3))->map(fn ($i) => apiOffering(['name' => "API child $i"]));
    $parents = $children->mapWithKeys(fn ($child, $index) => [$child->id => apiOffering(['name' => "API parent $index"])]);
    $parents->each(fn ($parent, $childId) => apiParts($parent, CatalogProduct::findOrFail($childId)));

    DB::flushQueryLog();
    DB::enableQueryLog();
    $response = $this->getJson(route('api.catalog.products.index'));
    $response->assertSuccessful();
    $partQueries = collect(DB::getQueryLog())->filter(fn ($entry) => str_contains($entry['query'], 'catalog_bundles'))->count();
    DB::disableQueryLog();

    expect($parents->count())->toBe(3)
        ->and($partQueries)->toBe(1);

    $target = $parents->first();

    DB::flushQueryLog();
    DB::enableQueryLog();
    $partResponse = $this->getJson(route('api.catalog.products.show', $target->id));
    $partResponse->assertSuccessful();
    $partQueries = collect(DB::getQueryLog())->filter(fn ($entry) => str_contains($entry['query'], 'catalog_bundles'))->count();
    DB::disableQueryLog();

    expect($partQueries)->toBe(1)
        ->and($partResponse->json('data.parts'))->toHaveCount(1);
});

it('caps unit price overrides on every API line shape', function (array $lines, string $error) {
    if (isset($lines['items'])) {
        $lines['items'][0]['custom'] = true;
    }
    if (isset($lines['catalog_rows'])) {
        $lines['catalog_rows'][0]['id'] = apiOffering()->id;
    }
    $before = Quote::count();

    $this->postJson(route('api.quotes.from_request'), $lines)
        ->assertUnprocessable()->assertJsonValidationErrors($error);

    expect(Quote::count())->toBe($before);
})->with([
    'legacy items' => [['items' => [['unit_price' => 100000000]]], 'items.0.unit_price'],
    'custom lines' => [['custom_lines' => [['unit_price' => 100000000]]], 'custom_lines.0.unit_price'],
    'catalog row override' => [['catalog_rows' => [['unit_price' => 100000000]]], 'catalog_rows.0.unit_price'],
]);

it('rejects an unknown lead on the API without creating the quote', function () {
    $product = apiOffering();
    $before = Quote::count();

    $this->postJson(route('api.quotes.from_request'), [
        'lead_id' => 2147483647,
        'catalog_rows' => [['id' => $product->id, 'quantity' => 1]],
    ])->assertUnprocessable()->assertJsonValidationErrors('lead_id');

    expect(Quote::count())->toBe($before)
        ->and(DB::table('lead_quotes')->where('lead_id', 2147483647)->count())->toBe(0);
});

it('enforces service-level caps so internal callers cannot bypass the API', function () {
    $product = apiOffering();
    $before = Quote::count();

    expect(fn () => app(QuoteService::class)->generateQuote([
        'catalog_rows' => [['id' => $product->id, 'unit_price' => 100000000]],
    ]))->toThrow(ValidationException::class)
        ->and(fn () => app(QuoteService::class)->generateQuote([
            'catalog_rows' => [['id' => $product->id]], 'lead_id' => 2147483647,
        ]))->toThrow(ValidationException::class)
        ->and(Quote::count())->toBe($before);
});

it('rejects the removed product_id alias with a targeted validation error', function (string $key, string $error) {
    $product = apiOffering();
    $before = Quote::count();

    $this->postJson(route('api.quotes.from_request'), [$key => [['product_id' => 2147483647]]])
        ->assertUnprocessable()->assertJsonValidationErrors($error);

    expect(Quote::count())->toBe($before);
})->with([
    'legacy items' => ['items', 'items.0.product_id'],
    'catalog rows' => ['catalog_rows', 'catalog_rows.0.product_id'],
    'custom lines' => ['custom_lines', 'custom_lines.0.product_id'],
]);

it('resolves an all-digit SKU itself before falling back to the identifier as an ID', function () {
    $bySku = apiOffering(['sku' => '90000001']);
    $other = apiOffering();

    expect(app(CatalogProductRepository::class)->findByIdOrSku($bySku->sku)->id)->toBe($bySku->id)
        ->and(app(CatalogProductRepository::class)->findByIdOrSku($other->id)->id)->toBe($other->id)
        ->and(app(CatalogProductRepository::class)->findByIdOrSku('no-such-offering-sku'))->toBeNull();
});
