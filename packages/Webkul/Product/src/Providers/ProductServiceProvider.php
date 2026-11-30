<?php

namespace Webkul\Product\Providers;

use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;
use Illuminate\Support\ServiceProvider;
use Konekt\Concord\Contracts\Concord;
use Webkul\Product\Console\Commands\ImportWebsiteMapping;
use Webkul\Product\Models\QuoteItem;
use Webkul\Product\Repositories\QuoteItemRepository;
use Webkul\Product\Services\QuoteService;
use Webkul\Quote\Repositories\QuoteItemRepository as BaseQuoteItemRepository;

class ProductServiceProvider extends ServiceProvider
{
    public function boot(Concord $concord): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__.'/../Routes/admin.php');
        $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'catalog');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'catalog');

        $this->registerBreadcrumbs();

        // Quote's Concord module boots after Product's; override only after both have booted.
        $concord->registerModel(\Webkul\Quote\Contracts\QuoteItem::class, QuoteItem::class);

        if ($this->app->runningInConsole()) {
            $this->commands([ImportWebsiteMapping::class]);
        }
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/menu.php', 'menu.admin');
        $this->mergeConfigFrom(__DIR__.'/../Config/acl.php', 'acl');
        $this->app->bind(BaseQuoteItemRepository::class, QuoteItemRepository::class);
        $this->app->singleton(QuoteService::class);
    }

    /**
     * Register the catalog breadcrumb trails owned by this package.
     */
    protected function registerBreadcrumbs(): void
    {
        Breadcrumbs::for('admin.catalog.products', function (BreadcrumbTrail $trail) {
            $trail->parent('products');
            $trail->push(trans('catalog::app.menu.products'), route('admin.catalog.products.index'));
        });

        Breadcrumbs::for('admin.catalog.products.create', function (BreadcrumbTrail $trail) {
            $trail->parent('admin.catalog.products');
            $trail->push(trans('catalog::app.products.create.title'), route('admin.catalog.products.create'));
        });

        Breadcrumbs::for('admin.catalog.products.edit', function (BreadcrumbTrail $trail, $product) {
            $trail->parent('admin.catalog.products');
            $trail->push(trans('catalog::app.products.edit.title'), route('admin.catalog.products.edit', $product->id));
        });
    }
}
