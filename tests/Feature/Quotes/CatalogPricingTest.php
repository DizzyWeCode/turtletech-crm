<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Webkul\Contact\Models\Person;
use Webkul\Product\Events\QuoteCreated;
use Webkul\Product\Models\CatalogCategory;
use Webkul\Product\Models\CatalogProduct;
use Webkul\Product\Repositories\CatalogProductRepository;
use Webkul\Product\Services\QuoteService;
use Webkul\Quote\Models\Quote;
use Webkul\Quote\Repositories\QuoteItemRepository;
use Webkul\Quote\Repositories\QuoteRepository;

uses(DatabaseTransactions::class);

function pricingOffering(array $attributes = []): CatalogProduct
{
    return app(CatalogProductRepository::class)->create(array_replace([
        'sku' => 'pricing-'.uniqid(), 'name' => 'Original offering', 'type' => 'service',
        'price' => 10, 'unit' => 'hour', 'active' => true,
    ], $attributes));
}

function pricingPart(CatalogProduct $child, array $attributes = []): array
{
    return array_replace([
        'component_product_id' => $child->id, 'quantity' => 1,
        'price' => null, 'included' => false, 'sort' => 0,
    ], $attributes);
}

function pricingQuote(array $payload): Quote
{
    $user = getDefaultAdmin();
    $person = Person::create(['name' => 'Pricing customer', 'user_id' => $user->id]);

    return app(QuoteService::class)->generateQuote(array_merge([
        'subject' => 'Catalog pricing test', 'user_id' => $user->id, 'person_id' => $person->id,
    ], $payload));
}

it('resolves base plus nonincluded row prices without legacy JSON pricing', function (string $type, ?float $rowPrice, bool $included, bool $custom, float $expected) {
    $child = pricingOffering(['price' => 12.3456]);
    $parent = pricingOffering([
        'type' => $type, 'price' => 5, 'price_is_custom' => $custom,
        'attributes' => ['pricing' => ['price' => 9999], 'color' => 'blue'],
        'parts' => [pricingPart($child, ['quantity' => 3, 'price' => $rowPrice, 'included' => $included])],
    ]);

    expect(app(QuoteService::class)->resolveSellPrice($parent))->toBe($expected)
        ->and($parent->attributes)->toBe(['color' => 'blue']);
})->with([
    'service fallback' => ['service', null, false, false, 42.0368],
    'good override' => ['good', 2.5, false, false, 12.5],
    'subscription included' => ['subscription', 20.0, true, false, 5.0],
    'explicit zero override' => ['service', 0.0, false, false, 5.0],
    'custom final' => ['service', 100.0, false, true, 5.0],
]);

it('persists multiplied component quantities overrides included discounts and snapshot metadata', function () {
    $charged = pricingOffering(['name' => 'Charged part', 'price' => 50]);
    $included = pricingOffering(['type' => 'subscription', 'price' => 7, 'billing_interval' => 'monthly', 'billing_term_months' => 12]);
    $parent = pricingOffering(['price' => 5, 'parts' => [
        pricingPart($charged, ['quantity' => 3, 'price' => 2.5]),
        pricingPart($included, ['quantity' => 2, 'included' => true, 'sort' => 1]),
    ]]);
    $quote = pricingQuote(['catalog_rows' => [['id' => $parent->id, 'quantity' => 4]]]);
    $lines = $quote->fresh()->items;
    $paid = $lines->firstWhere('catalog_product_id', $charged->id);
    $free = $lines->firstWhere('catalog_product_id', $included->id);

    expect($lines)->toHaveCount(3)
        ->and((float) $quote->grand_total)->toBe(50.0)
        ->and((float) $quote->sub_total)->toBe(50.0)
        ->and((float) $paid->quantity)->toBe(12.0)
        ->and((float) $paid->price)->toBe(2.5)
        ->and((float) $paid->total)->toBe(30.0)
        ->and((float) $free->quantity)->toBe(8.0)
        ->and((float) $free->price)->toBe(7.0)
        ->and((float) $free->discount_percent)->toBe(100.0)
        ->and((float) $free->discount_amount)->toBe(56.0)
        ->and((float) $free->total)->toBe(0.0)
        ->and($free->metadata)->toMatchArray([
            'included' => true, 'informational' => false, 'row_quantity' => 2,
            'billing_interval' => 'monthly', 'billing_term_months' => 12,
            'bundle' => ['id' => $parent->id, 'sku' => $parent->sku],
        ])
        ->and($paid->metadata['row_price'])->not->toBeNull()
        ->and($paid->metadata['component_row_id'])->toBe($parent->bundleComponents->first()->id);
});

it('charges only the final parent price while retaining informational parts and their inclusion status', function (bool $custom, ?float $override, float $expected) {
    $child = pricingOffering(['price' => 20]);
    $parent = pricingOffering(['price' => 15, 'price_is_custom' => $custom, 'parts' => [pricingPart($child, ['quantity' => 2])]]);
    $row = ['id' => $parent->id, 'quantity' => 3];
    if ($override !== null) {
        $row['unit_price'] = $override;
    }
    $quote = pricingQuote(['catalog_rows' => [$row]]);
    $line = $quote->items->firstWhere('catalog_product_id', $child->id);
    $parentLine = $quote->items->firstWhere('catalog_product_id', $parent->id);

    expect((float) $quote->grand_total)->toBe($expected)
        ->and($quote->items)->toHaveCount(2)
        ->and($parentLine->metadata['price_is_custom'])->toBe($custom)
        ->and($parentLine->metadata['price_overridden'])->toBe($override !== null)
        ->and((float) $line->quantity)->toBe(6.0)
        ->and((float) $line->discount_percent)->toBe(100.0)
        ->and((float) $line->discount_amount)->toBe(120.0)
        ->and((float) $line->total)->toBe(0.0)
        ->and($line->metadata['informational'])->toBeTrue()
        ->and($line->metadata['included'])->toBeFalse();
})->with(['custom' => [true, null, 45.0], 'override' => [false, 8.0, 24.0], 'free override' => [false, 0.0, 0.0]]);

it('omits a zero base parent for additive compositions but retains standalone free offerings', function () {
    $child = pricingOffering();
    $parent = pricingOffering(['price' => 0, 'parts' => [pricingPart($child)]]);
    $free = pricingOffering(['price' => 0]);
    $quote = pricingQuote(['catalog_rows' => [['id' => $parent->id], ['id' => $free->id]]]);

    expect($quote->items)->toHaveCount(2)
        ->and($quote->items->pluck('catalog_product_id')->all())->toBe([$child->id, $free->id])
        ->and((float) $quote->grand_total)->toBe(10.0);
});

it('keeps issued snapshots unchanged after catalog edits and quote item updates', function () {
    $product = pricingOffering(['description' => 'Original description', 'type' => 'subscription', 'billing_interval' => 'annual', 'billing_term_months' => 24]);
    $quote = pricingQuote(['catalog_rows' => [['sku' => $product->sku, 'metadata' => ['reference' => 'customer-1']]]]);
    $line = $quote->items->sole();
    $snapshot = $line->only(['sku', 'name', 'description', 'unit', 'item_type', 'price', 'metadata']);
    app(CatalogProductRepository::class)->update(['name' => 'Repriced', 'sku' => 'changed-'.uniqid(), 'price' => 999, 'description' => 'Changed', 'unit' => 'seat', 'billing_term_months' => 1], $product->id);
    app(QuoteItemRepository::class)->update(['quantity' => 2], $line->id);

    expect($line->fresh()->only(array_keys($snapshot)))->toBe($snapshot)
        ->and($line->fresh()->metadata['reference'])->toBe('customer-1')
        ->and($line->fresh()->product_id)->toBeNull();
});

it('accepts catalog_rows custom_lines and legacy items together and stores custom snapshots', function () {
    $product = pricingOffering();
    $quote = pricingQuote([
        'catalog_rows' => [['catalog_product_id' => $product->id, 'quantity' => 2]],
        'custom_lines' => [['name' => 'Consulting', 'description' => 'Scope', 'unit' => 'day', 'quantity' => 2, 'unit_price' => 3.125, 'metadata' => ['reference' => 'manual']]],
        'items' => [['sku' => $product->sku], ['custom' => true, 'name' => 'Legacy custom', 'unit_price' => 4]],
    ]);
    $custom = $quote->items->firstWhere('name', 'Consulting');

    expect($quote->items)->toHaveCount(4)
        ->and((float) $quote->grand_total)->toBe(40.25)
        ->and($custom->item_type)->toBe('custom')
        ->and($custom->catalog_product_id)->toBeNull()
        ->and($custom->product_id)->toBeNull()
        ->and($custom->description)->toBe('Scope')
        ->and($custom->unit)->toBe('day')
        ->and($custom->metadata)->toEqual(['reference' => 'manual', 'line_kind' => 'custom']);
});

it('rejects invalid service input without creating a quote', function (array $payload) {
    $before = Quote::count();
    expect(fn () => pricingQuote($payload))->toThrow(ValidationException::class);
    expect(Quote::count())->toBe($before);
})->with([
    'empty' => [[]],
    'unknown' => [['catalog_rows' => [['sku' => 'not-a-real-offering']]]],
    'negative price' => [['custom_lines' => [['unit_price' => -1]]]],
    'zero quantity' => [['custom_lines' => [['quantity' => 0]]]],
    'invalid metadata' => [['custom_lines' => [['metadata' => 'invalid']]]],
]);

it('rolls back persisted quotes and lines when a post-persistence listener fails', function () {
    $product = pricingOffering();
    $quotes = Quote::count();
    $lines = DB::table('quote_items')->count();
    Event::listen(QuoteCreated::class, function () {
        throw new RuntimeException('Simulated downstream failure');
    });

    try {
        expect(fn () => pricingQuote(['catalog_rows' => [['id' => $product->id]]]))->toThrow(RuntimeException::class, 'Simulated downstream failure');
        expect(Quote::count())->toBe($quotes)
            ->and(DB::table('quote_items')->count())->toBe($lines);
    } finally {
        Event::forget(QuoteCreated::class);
    }
});

it('rejects nesting in either direction and rolls back product fields categories and existing parts', function (bool $reverse) {
    $leaf = pricingOffering();
    $composition = pricingOffering(['parts' => [pricingPart($leaf)]]);
    $other = pricingOffering();
    $target = $reverse ? $leaf : $other;
    $child = $reverse ? $other : $composition;
    $category = CatalogCategory::create(['name' => 'Rollback category', 'slug' => 'rollback-'.uniqid()]);
    $target->categories()->attach($category->id);
    $before = $target->fresh()->getAttributes();
    $rows = DB::table('catalog_bundles')->orderBy('id')->get()->toJson();

    expect(fn () => app(CatalogProductRepository::class)->update([
        'name' => 'Must roll back', 'categories' => [], 'parts' => [pricingPart($child)],
    ], $target->id))->toThrow(ValidationException::class);

    expect($target->fresh()->getAttributes())->toBe($before)
        ->and($target->fresh()->categories->modelKeys())->toBe([$category->id])
        ->and(DB::table('catalog_bundles')->orderBy('id')->get()->toJson())->toBe($rows);
})->with(['composition as child' => false, 'used child becomes parent' => true]);

it('rejects self references duplicate rows and invalid row prices without replacing existing parts', function (string $invalid) {
    $child = pricingOffering();
    $parent = pricingOffering(['parts' => [pricingPart($child)]]);
    $rows = $parent->bundleComponents->toArray();
    $parts = match ($invalid) {
        'self' => [pricingPart($parent)],
        'duplicate' => [pricingPart($child), pricingPart($child)],
        'negative' => [pricingPart($child, ['price' => -1])],
    };
    expect(fn () => app(CatalogProductRepository::class)->update(['parts' => $parts], $parent->id))->toThrow(ValidationException::class);
    expect($parent->fresh()->bundleComponents->toArray())->toBe($rows);
})->with(['self', 'duplicate', 'negative']);

it('rolls back a newly created parent when composition validation fails', function () {
    $child = pricingOffering(['parts' => [pricingPart(pricingOffering())]]);
    $before = CatalogProduct::count();
    expect(fn () => pricingOffering(['parts' => [pricingPart($child)]]))->toThrow(ValidationException::class);
    expect(CatalogProduct::count())->toBe($before);
});

it('supports legacy bundle input and normalizes quantities while preserving omitted parts on update', function () {
    $child = pricingOffering();
    $parent = pricingOffering(['type' => 'bundle', 'bundle_components' => [pricingPart($child, ['quantity' => 0])]]);
    app(CatalogProductRepository::class)->update(['name' => 'Renamed'], $parent->id);
    $row = $parent->fresh()->bundleComponents->sole();
    expect($parent->fresh()->type)->toBe('service')
        ->and($row->quantity)->toBe(1)
        ->and($row->price)->toBeNull()
        ->and($row->included)->toBeFalse();
    app(CatalogProductRepository::class)->update(['parts' => []], $parent->id);
    expect($parent->fresh()->bundleComponents)->toBeEmpty();
});

it('strips the reserved accounting keys from caller metadata on catalog and custom lines', function () {
    $quote = pricingQuote([
        'catalog_rows' => [['id' => pricingOffering(['price' => 8])->id, 'quantity' => 2, 'metadata' => ['included' => true, 'reference' => 'row']]],
        'custom_lines' => [['name' => 'Forged free line', 'unit_price' => 50, 'metadata' => ['informational' => true, 'reference' => 'custom']]],
    ]);

    $catalog = $quote->items->firstWhere('item_type', 'service');
    $custom = $quote->items->firstWhere('item_type', 'custom');

    expect((float) $quote->grand_total)->toBe(66.0)
        ->and($catalog->metadata['reference'])->toBe('row')
        ->and($catalog->metadata)->not->toHaveKey('informational')
        ->and($catalog->metadata['included'])->toBeFalse()
        ->and((float) $catalog->total)->toBe(16.0)
        ->and($custom->metadata)->toEqual(['reference' => 'custom', 'line_kind' => 'custom'])
        ->and((float) $custom->discount_amount)->toBe(0.0)
        ->and((float) $custom->total)->toBe(50.0)
        ->and((float) $quote->discount_amount)->toBe(0.0);
});

it('never discounts raw lines that only claim included status outside the service', function () {
    $quote = app(QuoteRepository::class)->create([
        'subject' => 'Raw metadata claim', 'entity_type' => 'quotes',
        'user_id' => getDefaultAdmin()->id,
        'person_id' => Person::create(['name' => 'Raw claim customer', 'user_id' => getDefaultAdmin()->id])->id,
        'items' => [['name' => 'Claimed line', 'price' => 40, 'quantity' => 1, 'total' => 40, 'metadata' => ['informational' => true]]],
    ]);

    $line = $quote->items->sole();

    app(QuoteItemRepository::class)->update(['quantity' => 2, 'price' => 40, 'total' => 80], $line->id);

    expect((float) $line->fresh()->discount_percent)->toBe(0.0)
        ->and((float) $line->fresh()->discount_amount)->toBe(0.0)
        ->and((float) $line->fresh()->total)->toBe(80.0);
});

it('keeps discounting service-expanded included lines after external updates', function () {
    $child = pricingOffering(['price' => 9, 'billing_interval' => 'monthly']);
    $parent = pricingOffering(['price' => 3, 'parts' => [pricingPart($child, ['included' => true, 'quantity' => 2])]]);
    $quote = pricingQuote(['catalog_rows' => [['id' => $parent->id]]]);
    $line = $quote->items->firstWhere('catalog_product_id', $child->id);

    app(QuoteItemRepository::class)->update(['quantity' => 4], $line->id);

    expect((float) $line->fresh()->discount_percent)->toBe(100.0)
        ->and((float) $line->fresh()->discount_amount)->toBe(36.0)
        ->and((float) $line->fresh()->total)->toBe(0.0);
});
