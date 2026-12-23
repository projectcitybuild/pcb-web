<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Role;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('lists the members of a role sorted by username', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);
    $role = Role::factory()->create();
    $zulu = Account::factory()->create(['username' => 'zulu']);
    $alpha = Account::factory()->create(['username' => 'alpha']);
    $role->accounts()->attach([$zulu->id, $alpha->id]);
    Account::factory()->create();

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_ROLES_ACCOUNTS_INDEX, [$role, 'sort' => 'username', 'direction' => 'asc']))
        ->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonPath('data.0.id', $alpha->id)
        ->assertJsonPath('data.1.id', $zulu->id);
});

it('lists accounts without any role as members of the default role', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);
    $defaultRole = Role::factory()->member()->create();
    $roleless = Account::factory()->create();

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_ROLES_ACCOUNTS_INDEX, $defaultRole))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $roleless->id);
});

it('lists accounts with only donor roles as members of the default role', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);
    $defaultRole = Role::factory()->member()->create();
    $donor = Account::factory()->create();
    $donor->roles()->attach(Role::factory()->donor()->create());
    $untypedRoleHolder = Account::factory()->create();
    $untypedRoleHolder->roles()->attach(Role::factory()->create(['role_type' => null]));

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_ROLES_ACCOUNTS_INDEX, $defaultRole))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $donor->id);
});

it('forbids listing role members without the role view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_VIEW->value]);
    $role = Role::factory()->create();

    $this->actingAs($staff)
        ->getJson(route(RoutesWebAdmin::MANAGE_ROLES_ACCOUNTS_INDEX, $role))
        ->assertForbidden();
});

it('shows members\' full emails only to staff allowed to view emails', function (array $extraPermissions, string $expectedEmail) {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value, ...$extraPermissions]);
    $role = Role::factory()->create();
    $role->accounts()->attach(Account::factory()->create(['email' => 'alice@example.com']));

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_ROLES_ACCOUNTS_INDEX, $role))
        ->assertOk()
        ->assertJsonPath('data.0.email', $expectedEmail);
})->with([
    'without the email permission' => [[], 'a****@example.com'],
    'with the email permission' => [[WebManagePermission::ACCOUNTS_VIEW_EMAIL->value], 'alice@example.com'],
]);
