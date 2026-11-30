<?php

namespace Webkul\Product\Events;

class BundleExpanded
{
    /**
     * Create a new event instance.
     *
     * @param  mixed  $bundle  the parent bundle catalog product
     */
    public function __construct(
        public $bundle,
        /** The generated child quote lines. */
        public array $lines = []
    ) {}
}
