<?php

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Automation\Helpers\Entity\Quote as QuoteAutomation;
use Webkul\Contact\Models\Person;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\Pipeline;
use Webkul\Product\Models\Product;
use Webkul\Product\Repositories\CatalogProductRepository;
use Webkul\Product\Services\QuoteService;
use Webkul\Quote\Repositories\QuoteItemRepository;
use Webkul\Quote\Repositories\QuoteRepository;

uses(DatabaseTransactions::class);

function integrationSnapshotQuote()
{
    $user = getDefaultAdmin();
    $person = Person::create(['name' => 'Snapshot customer', 'user_id' => $user->id]);

    return app(QuoteService::class)->generateQuote([
        'subject' => 'Integration snapshot', 'user_id' => $user->id, 'person_id' => $person->id,
        'expired_at' => now()->addMonth()->toDateString(),
        'billing_address' => ['address' => '1 Street', 'country' => 'IN', 'state' => 'UP', 'city' => 'City', 'postcode' => '1'],
        'custom_lines' => [['name' => 'Snapshot consulting', 'unit_price' => 25, 'quantity' => 2, 'metadata' => ['reference' => 'original']]],
    ]);
}

it('preserves quote lines through header only repository and automation updates', function () {
    $quote = integrationSnapshotQuote();
    $before = $quote->items->sole()->getAttributes();
    app(QuoteRepository::class)->update(['entity_type' => 'quotes', 'subject' => 'Repository header'], $quote->id);
    expect($quote->fresh()->items->sole()->getAttributes())->toBe($before);

    app(QuoteAutomation::class)->executeActions((object) ['actions' => [[
        'id' => 'update_quote', 'attribute' => 'subject', 'value' => 'Automation header',
    ]]], $quote->fresh());
    expect($quote->fresh()->subject)->toBe('Automation header')
        ->and($quote->fresh()->items->sole()->getAttributes())->toBe($before);
});

it('roundtrips snapshot items through the core quote edit and save endpoints', function () {
    $quote = integrationSnapshotQuote();
    $line = $quote->items->sole();
    $this->withoutExceptionHandling();
    $this->actingAs(getDefaultAdmin(), 'user')->get(route('admin.quotes.edit', $quote->id))
        ->assertSuccessful()->assertSee('Snapshot consulting');
    $payload = $quote->only(['subject', 'user_id', 'person_id', 'billing_address', 'sub_total', 'grand_total']);
    $payload['expired_at'] = now()->addMonth()->toDateString();
    $payload['items'] = [$line->id => array_merge($line->only(['name', 'quantity', 'price', 'total', 'discount_amount', 'tax_amount']), ['final_total' => 50])];
    $this->put(route('admin.quotes.update', $quote->id), $payload)->assertRedirect();
    expect($line->fresh()->metadata)->toEqual(['reference' => 'original', 'line_kind' => 'custom'])
        ->and($line->fresh()->product_id)->toBeNull()
        ->and((float) $line->fresh()->price)->toBe(25.0);
});

it('keeps legacy product identity during partial repository updates', function () {
    $quote = integrationSnapshotQuote();
    $product = Product::create(['name' => 'Legacy product', 'sku' => uniqid('legacy-'), 'price' => 5, 'quantity' => 10]);
    $repository = app(QuoteItemRepository::class);
    $line = $repository->create(['quote_id' => $quote->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => 5, 'total' => 5]);
    $repository->update(['quantity' => 2], $line->id);
    expect($line->fresh()->product_id)->toBe($product->id)->and($line->fresh()->name)->toBe('Legacy product');
});

it('renders included snapshot PDF lines without subtracting their discount twice', function () {
    $repository = app(CatalogProductRepository::class);
    $child = $repository->create(['sku' => uniqid('child-'), 'name' => 'Included snapshot', 'type' => 'service', 'price' => 20]);
    $parent = $repository->create(['sku' => uniqid('parent-'), 'name' => 'Parent snapshot', 'type' => 'service', 'price' => 10,
        'parts' => [['component_product_id' => $child->id, 'quantity' => 1, 'included' => true]],
    ]);
    $base = integrationSnapshotQuote();
    $quote = app(QuoteService::class)->generateQuote(array_merge($base->only(['subject', 'user_id', 'person_id', 'billing_address']), [
        'catalog_rows' => [['id' => $parent->id]],
    ]));
    // sub_total is the server-computed total after discounts (snapshot-preserving behaviour).
    expect((float) $quote->sub_total)->toBe(10.0)
        ->and((float) $quote->discount_amount)->toBe(20.0)
        ->and((float) $quote->grand_total)->toBe(10.0);
    $snapshot = $quote->items->firstWhere('catalog_product_id', $child->id);
    $metadata = $snapshot->metadata;
    $repository->update(['name' => 'Changed catalog', 'price' => 999], $child->id);
    $items = $quote->items->mapWithKeys(fn ($item) => [$item->id => array_merge(
        $item->only(['name', 'quantity', 'price', 'discount_amount', 'tax_amount']),
        ['total' => $item->price * $item->quantity, 'final_total' => $item->price * $item->quantity - $item->discount_amount]
    )])->all();
    $payload = array_merge($quote->only(['subject', 'user_id', 'person_id', 'billing_address', 'sub_total', 'grand_total', 'discount_amount']), [
        'expired_at' => now()->addMonth()->toDateString(), 'items' => $items,
    ]);
    $this->actingAs(getDefaultAdmin(), 'user')->put(route('admin.quotes.update', $quote->id), $payload)->assertSessionHasNoErrors()->assertRedirect();
    expect($snapshot->fresh()->metadata)->toEqual($metadata)
        ->and($snapshot->fresh()->name)->toBe('Included snapshot')
        ->and((float) $snapshot->fresh()->price)->toBe(20.0)
        ->and((float) $snapshot->fresh()->discount_amount)->toBe(20.0);
    $quote = $quote->fresh();
    $html = view('admin::quotes.pdf', compact('quote'))->render();
    expect($html)->toContain('Included snapshot')->not->toContain('-20.00');
    app(QuoteItemRepository::class)->update(['quantity' => 3, 'price' => 12.5], $snapshot->id);
    expect((float) $snapshot->fresh()->discount_amount)->toBe(37.5)
        ->and((float) $snapshot->fresh()->discount_percent)->toBe(100.0);
});

it('labels informational children as priced by the parent and prefers included when both apply', function () {
    $repository = app(CatalogProductRepository::class);
    $child = $repository->create(['sku' => uniqid('info-child-'), 'name' => 'Informational child', 'type' => 'service', 'price' => 20]);
    $parent = $repository->create(['sku' => uniqid('info-parent-'), 'name' => 'Informational parent', 'type' => 'service', 'price' => 10,
        'parts' => [['component_product_id' => $child->id, 'quantity' => 1, 'included' => false]],
    ]);

    $base = integrationSnapshotQuote();
    $quote = app(QuoteService::class)->generateQuote(array_merge($base->only(['subject', 'user_id', 'person_id', 'billing_address']), [
        'catalog_rows' => [['id' => $parent->id, 'unit_price' => 10]],
    ]));
    $line = $quote->items->firstWhere('catalog_product_id', $child->id);

    expect($line->metadata)->toMatchArray(['informational' => true, 'included' => false]);

    $html = view('admin::quotes.pdf', ['quote' => $quote->fresh()])->render();
    expect($html)->toContain('Included in parent price');

    $this->actingAs(getDefaultAdmin(), 'user')->get(route('admin.quotes.edit', $quote->id))
        ->assertSuccessful()->assertSee('Included in parent price');

    // A custom parent price with an included component flips both flags; "Included" must win.
    $includedChild = $repository->create(['sku' => uniqid('both-child-'), 'name' => 'Both child', 'type' => 'service', 'price' => 20]);
    $customParent = $repository->create(['sku' => uniqid('both-parent-'), 'name' => 'Both parent', 'type' => 'service',
        'price' => 10, 'price_is_custom' => true,
        'parts' => [['component_product_id' => $includedChild->id, 'quantity' => 1, 'included' => true]],
    ]);
    $both = app(QuoteService::class)->generateQuote(array_merge($base->only(['subject', 'user_id', 'person_id', 'billing_address']), [
        'catalog_rows' => [['id' => $customParent->id]],
    ]));
    $bothLine = $both->items->firstWhere('catalog_product_id', $includedChild->id);

    expect($bothLine->metadata)->toMatchArray(['informational' => true, 'included' => true]);

    $bothHtml = view('admin::quotes.pdf', ['quote' => $both->fresh()])->render();
    expect($bothHtml)->toContain('Included')->not->toContain('Included in parent price');
});

it('attaches generated snapshot quotes to leads and saves new custom lines without legacy lead products', function () {
    $base = integrationSnapshotQuote();
    $pipeline = Pipeline::firstOrFail();
    $lead = Lead::create([
        'title' => 'Snapshot lead', 'user_id' => $base->user_id, 'person_id' => $base->person_id,
        'lead_pipeline_id' => $pipeline->id, 'lead_pipeline_stage_id' => $pipeline->stages()->value('id'),
    ]);
    $quote = app(QuoteService::class)->generateQuote(array_merge($base->only(['subject', 'user_id', 'person_id']), [
        'lead_id' => $lead->id, 'custom_lines' => [['name' => 'Lead snapshot', 'unit_price' => 10]],
    ]));
    expect($lead->fresh()->quotes->modelKeys())->toContain($quote->id);
    $line = $quote->items->sole();
    app(QuoteRepository::class)->update([
        'entity_type' => 'quotes', 'lead_id' => $lead->id,
        'items' => [$line->id => ['quantity' => 1], 'item_new' => [
            'name' => 'Added custom', 'quantity' => 1, 'price' => 5, 'total' => 5,
        ]],
    ], $quote->id);
    expect($quote->fresh()->items)->toHaveCount(2)->and($lead->fresh()->products)->toHaveCount(0);
});

it('attaches catalog generated quotes without silently importing unpriced legacy lead products', function () {
    $base = integrationSnapshotQuote();
    $pipeline = Pipeline::firstOrFail();
    $lead = Lead::create([
        'title' => 'Legacy product lead', 'user_id' => $base->user_id, 'person_id' => $base->person_id,
        'lead_pipeline_id' => $pipeline->id, 'lead_pipeline_stage_id' => $pipeline->stages()->value('id'),
    ]);
    $product = Product::create(['name' => 'Unrequested legacy product', 'sku' => uniqid('legacy-'), 'price' => 100, 'quantity' => 10]);
    Webkul\Lead\Models\Product::create([
        'lead_id' => $lead->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => 100, 'amount' => 100,
    ]);
    $quote = app(QuoteService::class)->generateQuote(array_merge($base->only(['subject', 'user_id', 'person_id']), [
        'lead_id' => $lead->id, 'custom_lines' => [['name' => 'Requested line', 'unit_price' => 10]],
    ]));
    expect($quote->items)->toHaveCount(1)
        ->and($quote->items->sole()->name)->toBe('Requested line')
        ->and((float) $quote->grand_total)->toBe(10.0)
        ->and($lead->fresh()->quotes->modelKeys())->toContain($quote->id);
});

it('does not update another quotes item through a submitted item id', function () {
    $first = integrationSnapshotQuote();
    $second = integrationSnapshotQuote();
    expect(fn () => app(QuoteRepository::class)->update([
        'entity_type' => 'quotes', 'items' => [$second->items->sole()->id => ['quantity' => 99]],
    ], $first->id))->toThrow(ModelNotFoundException::class);
    expect((float) $second->fresh()->items->sole()->quantity)->toBe(2.0);
});
