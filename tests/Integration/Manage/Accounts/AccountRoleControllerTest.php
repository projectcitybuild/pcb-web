<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Role;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['audit.console' => true]);
});

it('revokes permissions on the next request when an account loses a role', function () {
    config(['inertia.ssr.enabled' => false]);

    $actor = $this->adminAccount();
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_ROLES_INDEX))
        ->assertOk();

    $this->actingAs($actor)
        ->put('/manage/accounts/'.$staff->id.'/roles', [
            'account_role_ids' => [],
        ])
        ->assertRedirect();

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_ROLES_INDEX))
        ->assertForbidden();
});

it('audits account role changes through the manage endpoint', function () {
    $actor = $this->adminAccount();
    $account = Account::factory()->create();
    $role = Role::factory()->create(['name' => 'audited-role']);

    $this->actingAs($actor)
        ->put('/manage/accounts/'.$account->id.'/roles', [
            'account_role_ids' => [$role->id],
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account));

    $audit = $account->audits()->where('event', 'sync')->firstOrFail();

    expect($account->roles()->whereKey($role->id)->exists())->toBeTrue();
    expect($audit->user_id)->toBe($actor->getAuthIdentifier());
    expect($audit->new_values)->toBe(['role_names' => ['audited-role']]);
});
