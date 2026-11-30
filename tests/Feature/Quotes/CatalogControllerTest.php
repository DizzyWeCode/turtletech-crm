<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Contact\Models\Person;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\Pipeline;
use Webkul\Product\Models\CatalogProduct;
use Webkul\Product\Repositories\CatalogCategoryRepository;
use Webkul\Product\Repositories\CatalogProductRepository;
use Webkul\Quote\Models\Quote;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->actingAs(getDefaultAdmin(), 'user');
    $this->offering = app(CatalogProductRepository::class)->create([
        'sku' => 'controller-'.uniqid(), 'name' => 'Part', 'type' => 'service', 'price' => 12, 'active' => true,
    ]);
    $this->part = ['component_product_id' => $this->offering->id, 'quantity' => 2, 'price' => null, 'included' => false, 'sort' => 0];
    $this->payload = ['name' => 'Composition', 'type' => 'service', 'price' => 5, 'active' => 1, 'parts' => [$this->part]];
});

it('validates catalog product scalar and part fields', function (string $field, mixed $value) {
    $payload = $this->payload;
    data_set($payload, $field, $value);
    $before = CatalogProduct::count();
    $this->postJson(route('admin.catalog.products.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors($field);
    expect(CatalogProduct::count())->toBe($before);
})->with([
    'name required' => ['name', ''], 'unsupported bundle type' => ['type', 'bundle'],
    'negative base' => ['price', -1], 'base overflow' => ['price', 100000000],
    'noninteger quantity' => ['parts.0.quantity', 1.5], 'zero quantity' => ['parts.0.quantity', 0],
    'negative row price' => ['parts.0.price', -1], 'row price overflow' => ['parts.0.price', 100000000],
    'invalid included' => ['parts.0.included', 'yes'], 'negative sort' => ['parts.0.sort', -1],
    'missing child' => ['parts.0.component_product_id', 2147483647],
]);

it('rejects inactive duplicate nested and self-referencing parts through the controller', function (string $case) {
    $repository = app(CatalogProductRepository::class);
    if ($case === 'inactive') {
        $this->offering->update(['active' => false]);
    } elseif ($case === 'nested') {
        $leaf = $repository->create(['name' => 'Leaf', 'type' => 'service']);
        $repository->update(['parts' => [array_replace($this->part, ['component_product_id' => $leaf->id])]], $this->offering->id);
    } elseif ($case === 'duplicate') {
        $this->payload['parts'][] = $this->part;
    }
    if ($case === 'self') {
        $this->putJson(route('admin.catalog.products.update', $this->offering->id), $this->payload)
            ->assertUnprocessable()->assertJsonValidationErrors('parts.0.component_product_id');
    } else {
        $this->postJson(route('admin.catalog.products.store'), $this->payload)
            ->assertUnprocessable()->assertJsonValidationErrors('parts.0.component_product_id');
    }
})->with(['inactive', 'nested', 'duplicate', 'self']);

it('rejects converting an offering already used as a part into a composition', function () {
    app(CatalogProductRepository::class)->create($this->payload);
    $leaf = app(CatalogProductRepository::class)->create(['name' => 'Other leaf', 'type' => 'good']);
    $this->payload['parts'][0]['component_product_id'] = $leaf->id;
    $this->putJson(route('admin.catalog.products.update', $this->offering->id), $this->payload)
        ->assertUnprocessable()->assertJsonValidationErrors('parts');
});

it('roundtrips ordered nullable zero and included part fields through store edit and update', function () {
    $other = app(CatalogProductRepository::class)->create(['name' => 'Other part', 'type' => 'good', 'active' => true]);
    $this->payload['parts'] = [
        array_replace($this->part, ['price' => 0, 'included' => true, 'sort' => 1]),
        array_replace($this->part, ['component_product_id' => $other->id, 'quantity' => 3, 'sort' => 0]),
    ];
    $this->payload['price_is_custom'] = 1;
    $this->post(route('admin.catalog.products.store'), $this->payload)->assertRedirect(route('admin.catalog.products.index'));
    $parent = CatalogProduct::where('name', 'Composition')->sole();
    $response = $this->get(route('admin.catalog.products.edit', $parent->id));
    $response->assertSuccessful()->assertViewHas('product', fn ($product) => $product->bundleComponents->count() === 2)
        ->assertSee('parts[0][component_product_id]', false)->assertSee('parts[1][included]', false)
        ->assertSee('parts[1][price]', false)->assertSee('parts[0][sort]', false);
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);
    expect($xpath->evaluate('string(//input[@name="parts[0][quantity]"]/@value)'))->toBe('3')
        ->and($xpath->evaluate('string(//input[@name="parts[0][price]"]/@value)'))->toBe('')
        ->and($xpath->evaluate('string(//input[@name="parts[1][price]"]/@value)'))->toBe('0.0000')
        ->and($xpath->evaluate('string(//input[@name="parts[1][included]" and @checked]/@value)'))->toBe('1')
        ->and($xpath->evaluate('string(//select[@name="parts[0][component_product_id]"]/option[@selected]/@value)'))->toBe((string) $other->id);
    $rows = $parent->fresh()->bundleComponents;
    expect($rows->pluck('component_product_id')->all())->toBe([$other->id, $this->offering->id])
        ->and($rows[0]->price)->toBeNull()
        ->and((float) $rows[1]->price)->toBe(0.0)
        ->and($rows[1]->included)->toBeTrue()
        ->and($parent->price_is_custom)->toBeTrue();

    $this->payload['parts'] = [array_replace($this->part, ['quantity' => 4, 'price' => 1.25])];
    $this->put(route('admin.catalog.products.update', $parent->id), $this->payload)->assertRedirect();
    $row = $parent->fresh()->bundleComponents->sole();
    expect($row->quantity)->toBe(4)->and((float) $row->price)->toBe(1.25)->and($row->included)->toBeFalse();
    unset($this->payload['parts']);
    $this->put(route('admin.catalog.products.update', $parent->id), $this->payload)->assertRedirect();
    expect($parent->fresh()->bundleComponents)->toBeEmpty()->and($parent->fresh()->price_is_custom)->toBeFalse();
});

it('renders the offering picker as a progressive enhancement over the named select', function () {
    $parent = app(CatalogProductRepository::class)->create($this->payload);

    $response = $this->get(route('admin.catalog.products.edit', $parent->id))->assertSuccessful();
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);

    $row = $xpath->query('//div[@data-part and @data-index="0"]')->item(0);

    expect($row)->not->toBeNull()
        ->and($xpath->query('.//select[@name="parts[0][component_product_id]" and @data-offering-native and @required]', $row)->length)->toBe(1)
        ->and($xpath->query('.//div[@data-offering-picker and contains(concat(" ", normalize-space(@class), " "), " hidden ")]', $row)->length)->toBe(1)
        ->and($xpath->query('.//button[@data-offering-toggle and @aria-controls="part-0-offering-panel" and @aria-expanded="false"]', $row)->length)->toBe(1)
        ->and($xpath->query('.//div[@id="part-0-offering-panel" and @data-offering-panel]', $row)->length)->toBe(1)
        ->and(trim($xpath->evaluate('string(.//input[@data-offering-search]/@placeholder)', $row)))->toBe('Search offerings')
        ->and($xpath->query('.//ul[@data-offering-list and @role="listbox"]', $row)->length)->toBe(1)
        ->and(trim($xpath->evaluate('string(.//span[@data-offering-label])', $row)))->toBe("Part ({$this->offering->sku})")
        ->and(trim($xpath->evaluate('string(.//p[@data-offering-empty])', $row)))->toBe('No offerings match your search.');
});

it('shows the rolled-up sell price and checked categories on the edit page', function () {
    $category = app(CatalogCategoryRepository::class)->create(['name' => 'Managed services']);
    $parent = app(CatalogProductRepository::class)->create(array_replace($this->payload, ['categories' => [$category->id]]));

    $response = $this->get(route('admin.catalog.products.edit', $parent->id))->assertSuccessful();
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);

    expect(trim($xpath->evaluate('string(//*[@data-sell-price])')))->toBe(core()->formatBasePrice(29))
        ->and($xpath->evaluate('string(//input[@name="categories[]" and @value="'.$category->id.'" and @checked]/@value)'))->toBe((string) $category->id);
});

it('shows delete affordance on edit page with confirm modal hooks', function () {
    $parent = app(CatalogProductRepository::class)->create(['name' => 'Test offering']);

    $response = $this->get(route('admin.catalog.products.edit', $parent->id))->assertSuccessful();
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);

    expect($xpath->query('//button[@data-delete-offering]')->length)->toBe(1)
        ->and($xpath->evaluate('string(//form[@id="catalog-product-delete-form"]/@action)'))->toBe(route('admin.catalog.products.destroy', $parent->id))
        ->and($xpath->evaluate('string(//form[@id="catalog-product-delete-form"]/@method)'))->toBe('POST')
        ->and($xpath->evaluate('string(//form[@id="catalog-product-delete-form"]//input[@name="_method"]/@value)'))->toBe('DELETE');
});

it('redisplays submitted parts after a validation failure rather than stored values', function () {
    $parent = app(CatalogProductRepository::class)->create($this->payload);
    $url = route('admin.catalog.products.edit', $parent->id);
    $this->payload['name'] = '';
    $this->payload['parts'][0]['quantity'] = 7;
    $this->payload['parts'][0]['price'] = '3.4567';
    $this->from($url)->put(route('admin.catalog.products.update', $parent->id), $this->payload)
        ->assertRedirect($url)->assertSessionHasErrors('name')->assertSessionHasInput('parts.0.quantity', 7);
    $this->get($url)->assertSuccessful()->assertSee('value="7"', false)->assertSee('value="3.4567"', false);
    expect($parent->fresh()->bundleComponents->sole()->quantity)->toBe(2);
});

it('clears subscription-only billing fields when an offering changes type', function () {
    $parent = app(CatalogProductRepository::class)->create(array_replace($this->payload, ['type' => 'subscription', 'billing_interval' => 'monthly', 'billing_term_months' => 12]));
    $this->put(route('admin.catalog.products.update', $parent->id), array_merge($this->payload, ['billing_interval' => 'annual', 'billing_term_months' => 24]))->assertRedirect();
    expect($parent->fresh()->billing_interval)->toBeNull()->and($parent->fresh()->billing_term_months)->toBeNull();
});

it('validates quote builder rows and custom lines before generating quotes', function (array $changes, string $error) {
    $payload = ['subject' => 'Builder validation', 'catalog_rows' => [['id' => $this->offering->id, 'quantity' => 1]]];
    $payload = array_replace_recursive($payload, $changes);
    $before = Quote::count();
    $this->postJson(route('admin.catalog.quote_builder.create'), $payload)->assertUnprocessable()->assertJsonValidationErrors($error);
    expect(Quote::count())->toBe($before);
})->with([
    'empty subject' => [['subject' => ''], 'subject'],
    'unknown offering' => [['catalog_rows' => [['id' => 2147483647]]], 'catalog_rows.0.id'],
    'zero quantity' => [['catalog_rows' => [['quantity' => 0]]], 'catalog_rows.0.quantity'],
    'negative override' => [['catalog_rows' => [['unit_price' => -1]]], 'catalog_rows.0.unit_price'],
    'untrusted row field' => [['catalog_rows' => [['metadata' => ['included' => true]]]], 'catalog_rows.0'],
    'custom name required' => [['custom_lines' => [['quantity' => 1, 'unit_price' => 1]]], 'custom_lines.0.name'],
    'negative custom price' => [['custom_lines' => [['name' => 'Manual', 'quantity' => 1, 'unit_price' => -1]]], 'custom_lines.0.unit_price'],
]);

it('requires at least one builder line and rejects inactive offerings', function () {
    $this->postJson(route('admin.catalog.quote_builder.create'), ['subject' => 'Empty'])->assertUnprocessable()->assertJsonValidationErrors('catalog_rows');
    $this->postJson(route('admin.catalog.quote_builder.create'), ['subject' => 'No lead', 'catalog_rows' => [['id' => $this->offering->id, 'quantity' => 1]]])
        ->assertUnprocessable()->assertJsonValidationErrors('lead_id');
    $this->offering->update(['active' => false]);
    $this->postJson(route('admin.catalog.quote_builder.create'), ['subject' => 'Inactive', 'catalog_rows' => [['id' => $this->offering->id, 'quantity' => 1]]])
        ->assertUnprocessable()->assertJsonValidationErrors('catalog_rows.0.id');
});

it('scopes the quote builder lead list and lead selection to the authorized user', function () {
    $admin = getDefaultAdmin();
    $admin->update(['view_permission' => 'individual']);

    // Re-bind the guard so bouncer() reads the updated scope instead of the stale instance
    // captured by the beforeEach actingAs() call.
    $this->actingAs($admin, 'user');

    $role = Role::create([
        'name' => 'Builder scope role '.bin2hex(random_bytes(6)),
        'description' => 'Created by the quote builder scope test.',
        'permission_type' => 'all',
    ]);
    $other = User::create([
        'name' => 'Builder scope other',
        'email' => 'builder-scope-'.bin2hex(random_bytes(6)).'@example.invalid',
        'password' => bcrypt('correct-horse-battery-staple'),
        'status' => 1,
        'role_id' => $role->id,
        'view_permission' => 'individual',
    ]);

    $pipeline = Pipeline::firstOrFail();

    $makeLead = function (string $title, int $ownerId) use ($pipeline) {
        $person = Person::create(['name' => $title.' contact', 'user_id' => $ownerId]);

        return Lead::create([
            'title' => $title,
            'user_id' => $ownerId,
            'person_id' => $person->id,
            'lead_pipeline_id' => $pipeline->id,
            'lead_pipeline_stage_id' => $pipeline->stages()->value('id'),
        ]);
    };

    $own = $makeLead('Visible builder lead', $admin->id);
    $foreign = $makeLead('Hidden builder lead', $other->id);

    $response = $this->get(route('admin.catalog.quote_builder.index'))->assertSuccessful();
    $leadIds = $response->viewData('leads')->pluck('id')->all();

    expect($leadIds)->toContain($own->id)->not->toContain($foreign->id);

    $before = Quote::count();
    $this->postJson(route('admin.catalog.quote_builder.create'), [
        'lead_id' => $foreign->id,
        'subject' => 'Foreign lead quote',
        'catalog_rows' => [['id' => $this->offering->id, 'quantity' => 1]],
    ])->assertUnprocessable()->assertJsonValidationErrors('lead_id');

    expect(Quote::count())->toBe($before);

    $this->postJson(route('admin.catalog.quote_builder.create'), [
        'lead_id' => $own->id,
        'subject' => 'Own lead quote',
        'catalog_rows' => [['id' => $this->offering->id, 'quantity' => 1]],
    ])->assertRedirect();
});

it('serves the products datagrid with working sorting and filters', function (array $params) {
    $this->withHeader('X-Requested-With', 'XMLHttpRequest')
        ->get(route('admin.catalog.products.index', $params))
        ->assertOk()
        ->assertJsonStructure(['columns', 'records']);
})->with([
    'default page' => [['pagination' => ['page' => 1, 'per_page' => 10]]],
    'sorted by sku' => [['sort' => ['column' => 'sku', 'order' => 'desc'], 'pagination' => ['page' => 1, 'per_page' => 10]]],
    'name search' => [['search' => 'offering', 'pagination' => ['page' => 1, 'per_page' => 10]]],
]);

it('validates API legacy and new line shapes', function (array $payload, string $error) {
    actingAsSanctumAuthenticatedAdmin();
    $this->postJson(route('api.quotes.from_request'), $payload)->assertUnprocessable()->assertJsonValidationErrors($error);
})->with([
    'no lines' => [[], 'items'],
    'legacy negative quantity' => [['items' => [['custom' => true, 'quantity' => -1]]], 'items.0.quantity'],
    'new negative price' => [['custom_lines' => [['unit_price' => -1]]], 'custom_lines.0.unit_price'],
    'new malformed row' => [['catalog_rows' => ['invalid']], 'catalog_rows.0'],
    'unknown sku' => [['catalog_rows' => [['sku' => 'unknown-catalog-sku']]], 'catalog_rows'],
]);
