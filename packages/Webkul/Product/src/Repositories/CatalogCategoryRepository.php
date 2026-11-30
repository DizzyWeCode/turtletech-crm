<?php

namespace Webkul\Product\Repositories;

use Illuminate\Container\Container;
use Illuminate\Support\Str;
use Webkul\Core\Eloquent\Repository;
use Webkul\Product\Contracts\CatalogCategory;

class CatalogCategoryRepository extends Repository
{
    /**
     * Searchable fields.
     */
    protected $fieldSearchable = [
        'name',
        'slug',
        'description',
    ];

    /**
     * Create a new repository instance.
     */
    public function __construct(Container $container)
    {
        parent::__construct($container);
    }

    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return CatalogCategory::class;
    }

    /**
     * Create a category, deriving the slug when absent.
     */
    public function create(array $attributes)
    {
        $attributes['slug'] = $attributes['slug'] ?? Str::slug($attributes['name']);

        return parent::create($attributes);
    }

    /**
     * Update a category.
     */
    public function update(array $attributes, $id)
    {
        if (empty($attributes['slug']) && ! empty($attributes['name'])) {
            $attributes['slug'] = Str::slug($attributes['name']);
        }

        return parent::update($attributes, $id);
    }
}
