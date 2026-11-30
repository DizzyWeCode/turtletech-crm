<?php

namespace Webkul\Product\Events;

class QuoteLineAdded
{
    /**
     * Create a new event instance.
     *
     * @param  mixed  $quoteLine  the quote item contract instance
     */
    public function __construct(
        public $quoteLine,
        /** Configuration/options the line was resolved from. */
        public array $options = []
    ) {}
}
