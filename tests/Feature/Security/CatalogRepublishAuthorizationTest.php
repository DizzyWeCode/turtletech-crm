<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Laravel\Sanctum\Sanctum;
use Webkul\Product\Http\Middleware\EnsureAdministrator;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

/**
 * Catalog republishing is fenced by `EnsureAdministrator`. Its guard used to compare
 * `permission_type === 'all'` before coalescing, so any truthy permission_type passed the
 * check; every role variant is pinned here.
 */
function grantingUser(string $permissionType): User
{
    $role = Role::create([
        'name' => 'Operator '.uniqid(),
        'description' => 'Limited operator',
        'permission_type' => $permissionType,
        'permissions' => [],
    ]);

    return User::create([
        'name' => 'Operator',
        'email' => 'operator-'.uniqid().'@example.com',
        'password' => bcrypt('operator123'),
        'status' => 1,
        'view_permission' => 'individual',
        'role_id' => $role->id,
    ]);
}

it('requires an identity before reaching the import endpoint', function () {
    $this->postJson(route('api.catalog.import'), ['rows' => []])->assertUnauthorized();
});

it('rejects catalog publishing for every non-administrator permission type', function (string $permissionType) {
    Sanctum::actingAs(grantingUser($permissionType), ['*']);

    $this->postJson(route('api.catalog.import'), ['rows' => []])->assertForbidden();
})->with([
    'custom role' => ['custom'],
    'individual role' => ['individual'],
    'none role' => ['none'],
]);

it('rejects users whose role is missing entirely', function () {
    /**
     * `users.role_id` is foreign-keyed, so the null-role guard is exercised against the
     * middleware directly with an unsaved user whose role was never attached.
     */
    $request = Request::create('/api/catalog/import', 'POST');
    $request->setUserResolver(fn () => User::make(['name' => 'Roleless']));

    $response = app(EnsureAdministrator::class)
        ->handle($request, fn () => response('allowed'));

    expect($response->getStatusCode())->toBe(403);
});

it('lets an administrator publish catalog rows through the API', function () {
    actingAsSanctumAuthenticatedAdmin();

    $result = $this->postJson(route('api.catalog.import'), ['rows' => [
        ['sku' => 'republished-'.uniqid(), 'name' => 'Republished offering', 'type' => 'service', 'price' => 9],
    ]])->assertOk()->json();

    expect($result['created'])->toBe(1)
        ->and($result['updated'])->toBe(0);
});
