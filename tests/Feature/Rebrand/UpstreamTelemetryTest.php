<?php

use Webkul\Installer\Http\Controllers\ImageCacheController;
use Webkul\Installer\Listeners\Installer;

it('serves the legacy image cache route from a local asset', function () {
    $response = (new ImageCacheController)->getImage('krayin.png');

    expect($response->status())->toBe(200)
        ->and($response->headers->get('Content-Type'))->toContain('image/')
        ->and($response->headers->get('Etag'))->not()->toBeNull()
        ->and($response->headers->has('Admin-Name'))->toBeFalse()
        ->and($response->headers->has('Admin-Email'))->toBeFalse();
});

it('kept the install telemetry listener out of the codebase', function () {
    expect(class_exists(Installer::class))->toBeFalse();
});

it('does not leave upstream links in the powered-by default', function () {
    $coreConfig = (string) file_get_contents(__DIR__.'/../../../packages/Webkul/Admin/src/Config/core_config.php');

    expect(str_contains($coreConfig, 'krayincrm.com'))->toBeFalse()
        ->and(str_contains($coreConfig, 'webkul.com'))->toBeFalse()
        ->and(str_contains($coreConfig, 'TurtleTech CRM'))->toBeTrue();
});

it('points the admin help menu at the TurtleTech repository', function () {
    $support = (string) file_get_contents(__DIR__.'/../../../packages/Webkul/Admin/src/Config/support.php');

    expect(str_contains($support, 'krayincrm.com'))->toBeFalse()
        ->and(str_contains($support, 'webkul.com'))->toBeFalse()
        ->and(str_contains($support, 'github.com/DizzyWeCode/turtletech-crm'))->toBeTrue();
});

it('does not leave upstream links in the installer or console output', function () {
    foreach ([
        'packages/Webkul/Installer/src/Resources/views/installer/index.blade.php',
        'packages/Webkul/Installer/src/Events/ComposerEvents.php',
    ] as $relative) {
        $content = (string) file_get_contents(__DIR__.'/../../../'.$relative);

        expect(str_contains($content, 'krayincrm.com'))->toBeFalse()
            ->and(str_contains($content, 'webkul.com'))->toBeFalse();
    }
});
