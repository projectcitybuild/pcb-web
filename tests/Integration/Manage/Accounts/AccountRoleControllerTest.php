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

it('forbids updating roles without the roles assign permission', function () {
    $editor = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $role = Role::factory()->create();

    $this->actingAs($editor)
        ->put('/manage/accounts/'.$editor->id.'/roles', [
            'account_role_ids' => [$role->id],
        ])
        ->assertForbidden();

    expect($editor->roles()->whereKey($role->id)->exists())->toBeFalse();
});

it('prevents an account editor from promoting themselves to an admin role', function () {
    $editor = $this->createStaffAccountWithPermissions([
        WebManagePermission::ACCOUNTS_EDIT->value,
        WebManagePermission::ROLES_ASSIGN->value,
    ]);
    $adminRole = Role::factory()->administrator()->create();

    $this->actingAs($editor)
        ->put('/manage/accounts/'.$editor->id.'/roles', [
            'account_role_ids' => [$adminRole->id],
        ])
        ->assertForbidden();

    expect($editor->fresh()->isAdmin())->toBeFalse();
    expect($editor->roles()->whereKey($adminRole->id)->exists())->toBeFalse();
});

it('prevents a non-admin from removing an admin role from an account', function () {
    $editor = $this->createStaffAccountWithPermissions([
        WebManagePermission::ACCOUNTS_EDIT->value,
        WebManagePermission::ROLES_ASSIGN->value,
    ]);
    $adminRole = Role::factory()->administrator()->create();
    $admin = Account::factory()->create();
    $admin->roles()->attach($adminRole->id);

    $this->actingAs($editor)
        ->put('/manage/accounts/'.$admin->id.'/roles', [
            'account_role_ids' => [],
        ])
        ->assertForbidden();

    expect($admin->fresh()->isAdmin())->toBeTrue();
});

it('allows a non-admin role assigner to grant non-admin roles', function () {
    $editor = $this->createStaffAccountWithPermissions([
        WebManagePermission::ACCOUNTS_EDIT->value,
        WebManagePermission::ROLES_ASSIGN->value,
    ]);
    $role = Role::factory()->create(['is_admin' => false]);

    $this->actingAs($editor)
        ->put('/manage/accounts/'.$editor->id.'/roles', [
            'account_role_ids' => [$role->id],
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $editor));

    expect($editor->roles()->whereKey($role->id)->exists())->toBeTrue();
});
