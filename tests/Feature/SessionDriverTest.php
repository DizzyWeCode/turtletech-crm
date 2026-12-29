<?php

use Illuminate\Session\Store;

/*
|--------------------------------------------------------------------------
| PHP 8.6 session handlers
|--------------------------------------------------------------------------
|
| PHP 8.6 deprecates classes implementing `SessionHandlerInterface` without a
| `create_sid()` method, and Laravel 12's bundled handlers do not declare one.
| Resolving either configured driver therefore used to throw an `ErrorException`
| from the bootstrap-time deprecation. `AppServiceProvider` preloads the handlers
| with error suppression; these tests keep that workaround honest.
|
*/

it('resolves the session driver on the installed PHP version', function (string $driver) {
    config(['session.driver' => $driver]);

    app('session')->forgetDrivers();

    expect(app('session')->driver())->toBeInstanceOf(Store::class);
})->with([
    'file' => 'file',
    'array' => 'array',
]);
