<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Webkul\Contact\Models\Person;
use Webkul\Product\Repositories\CatalogProductRepository;
use Webkul\Product\Services\QuoteService;

uses(DatabaseTransactions::class);

/**
 * QuoteService always casts row quantities to float; the `quote_items.quantity` column only
 * stores them since the widening migration, which is asserted here against the real schema.
 */
it('round-trips fractional catalog and custom quantities', function () {
    $offering = app(CatalogProductRepository::class)->create([
        'sku' => 'fractional-'.uniqid(), 'name' => 'Fractional hourly', 'type' => 'service',
        'price' => 40, 'active' => true,
    ]);
    $user = getDefaultAdmin();
    $person = Person::create(['name' => 'Fractional customer', 'user_id' => $user->id]);

    $quote = app(QuoteService::class)->generateQuote([
        'subject' => 'Fractional quantities', 'user_id' => $user->id, 'person_id' => $person->id,
        'catalog_rows' => [['id' => $offering->id, 'quantity' => 1.5]],
        'custom_lines' => [['name' => 'Fractional ad-hoc', 'unit_price' => 10, 'quantity' => 0.375]],
    ]);

    $rows = $quote->fresh()->items;
    $catalog = $rows->firstWhere('catalog_product_id', $offering->id);
    $custom = $rows->firstWhere('item_type', 'custom');

    expect((float) $catalog->quantity)->toBe(1.5)
        ->and((float) $catalog->total)->toBe(60.0)
        ->and((float) $custom->quantity)->toBe(0.375)
        ->and((float) $custom->total)->toBe(3.75)
        ->and((float) $quote->grand_total)->toBe(63.75);
});

it('still accepts whole quantities unchanged', function () {
    $offering = app(CatalogProductRepository::class)->create([
        'sku' => 'whole-'.uniqid(), 'name' => 'Whole unit offering', 'type' => 'service',
        'price' => 5, 'active' => true,
    ]);
    $user = getDefaultAdmin();
    $person = Person::create(['name' => 'Whole customer', 'user_id' => $user->id]);

    $quote = app(QuoteService::class)->generateQuote([
        'subject' => 'Whole quantities', 'user_id' => $user->id, 'person_id' => $person->id,
        'catalog_rows' => [['id' => $offering->id, 'quantity' => 3]],
    ]);

    expect((float) $quote->items->sole()->quantity)->toBe(3.0)
        ->and((float) $quote->grand_total)->toBe(15.0);
});

it('keeps rejecting quantities too small to charge', function () {
    $user = getDefaultAdmin();

    expect(fn () => app(QuoteService::class)->generateQuote([
        'subject' => 'Sub-minimum', 'user_id' => $user->id,
        'custom_lines' => [['name' => 'Dust', 'unit_price' => 10, 'quantity' => 0.001]],
    ]))->toThrow(ValidationException::class);
});
