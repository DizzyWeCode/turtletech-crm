<?php

namespace Webkul\Product\Events;

class QuoteCreated
{
    /**
     * Create a new event instance.
     *
     * @param  mixed  $quote  the quote contract instance after creation
     */
    public function __construct(
        public $quote,
        /** Any catalog option payloads the quote was generated from. */
        public array $request = []
    ) {}
}
