<?php

use Webkul\Automation\Helpers\Entity\Quote;
use Webkul\Product\Models\QuoteItem;
use Webkul\Quote\Repositories\QuoteItemRepository;
use Webkul\Quote\Repositories\QuoteRepository;

/**
 * Every quote flow resolves the quote lines through the container.
 *
 * The Product package binds its relaxed quote-line repository against the core
 * repository (so snapshot and custom lines are storable in core flows too) and re-registers
 * the core `Webkul\Quote\Contracts\QuoteItem` contract against its extended model via Concord.
 * If the relaxed repository ever resolves an unregistered contract again — e.g. the
 * package-local one — any flow that type-hints the core repository (the core quote
 * repository, the Automation quote helper) fails with
 * `Target [Webkul\Product\Contracts\QuoteItem] is not instantiable` while its views
 * render.
 */
it('resolves the core quote-item repository binding into the wiped catalog model', function () {
    $repository = app(QuoteItemRepository::class);

    expect($repository)->toBeInstanceOf(Webkul\Product\Repositories\QuoteItemRepository::class);
});

it('resolves the quote item model through the re-registered core contract', function () {
    $model = app(QuoteItemRepository::class)->getModel();

    expect($model)->toBeInstanceOf(QuoteItem::class)
        ->and($model->getFillable())->toContain('item_type', 'unit', 'metadata');
});

it('resolves the flows that type-hint the core quote repositories without failing', function () {
    expect(app(QuoteRepository::class))
        ->toBeInstanceOf(QuoteRepository::class)
        ->and(app(Quote::class))
        ->toBeInstanceOf(Quote::class);
});
