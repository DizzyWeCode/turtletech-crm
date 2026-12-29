<?php

namespace App\Providers;

use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\CacheBasedSessionHandler;
use Illuminate\Session\CookieSessionHandler;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Session\FileSessionHandler;
use Illuminate\Session\NullSessionHandler;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Laravel 12's bundled session handlers do not declare `create_sid()`, which
     * `SessionHandlerInterface` starts requiring in PHP 9 and which PHP 8.6 already
     * reports as a deprecation. The notice is emitted while the class is compiled, and
     * Laravel's error handler turns it into an `ErrorException`, so resolving the `file`
     * or `array` driver fails. Declaring the handlers once with error suppression keeps
     * the deprecation out of bootstrap; Laravel 13 implements the methods, so this list
     * becomes a harmless preload once the framework is upgraded.
     *
     * @var list<class-string>
     */
    private const LEGACY_SESSION_HANDLERS = [
        FileSessionHandler::class,
        ArraySessionHandler::class,
        CacheBasedSessionHandler::class,
        CookieSessionHandler::class,
        DatabaseSessionHandler::class,
        NullSessionHandler::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        foreach (self::LEGACY_SESSION_HANDLERS as $handler) {
            @class_exists($handler);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
