<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Permission;
use App\Models\Role;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('revokes permissions on the next request when a role loses a permission', function () {
    config(['inertia.ssr.enabled' => false]);

    $actor = $this->adminAccount();
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);
    $role = $staff->roles()->firstOrFail();

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_ROLES_INDEX))
        ->assertOk();

    $this->actingAs($actor)
        ->put(route(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_UPDATE, $role), [
            'role_permission_ids' => [],
        ])
        ->assertRedirect();

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_ROLES_INDEX))
        ->assertForbidden();
});

it('replaces the role permissions and audits the change', function () {
    config(['audit.console' => true]);
    $assigner = $this->createStaffAccountWithPermissions([WebManagePermission::PERMISSIONS_ASSIGN->value]);
    $role = Role::factory()->create();
    $removed = Permission::create(['name' => 'web.manage.removed']);
    $added = Permission::create(['name' => 'web.manage.added']);
    $role->permissions()->attach($removed);

    $this->actingAs($assigner)
        ->put(route(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_UPDATE, $role), [
            'role_permission_ids' => [$added->id],
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ROLES_INDEX))
        ->assertSessionHas('success', 'Role permissions updated successfully.');

    expect($role->permissions()->pluck('permissions.id')->all())->toBe([$added->id]);
    $audit = $role->audits()->where('event', 'sync')->firstOrFail();
    expect($audit->user_id)->toBe($assigner->id)
        ->and($audit->new_values)->toBe(['permission_names' => ['web.manage.added']]);
});

it('rejects permission ids that do not exist without changing the role', function () {
    $assigner = $this->createStaffAccountWithPermissions([WebManagePermission::PERMISSIONS_ASSIGN->value]);
    $role = Role::factory()->create();
    $kept = Permission::create(['name' => 'web.manage.kept']);
    $role->permissions()->attach($kept);

    $this->actingAs($assigner)
        ->put(route(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_UPDATE, $role), [
            'role_permission_ids' => [$kept->id, 999999],
        ])
        ->assertSessionHasErrors('role_permission_ids.1');

    expect($role->permissions()->pluck('permissions.id')->all())->toBe([$kept->id]);
});

it('forbids viewing or changing role permissions without the permission assign permission', function () {
    $editor = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
    $role = Role::factory()->create();
    $permission = Permission::create(['name' => 'web.manage.added']);

    $this->actingAs($editor)
        ->get(route(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_INDEX, $role))
        ->assertForbidden();

    $this->actingAs($editor)
        ->put(route(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_UPDATE, $role), [
            'role_permission_ids' => [$permission->id],
        ])
        ->assertForbidden();

    expect($role->permissions()->count())->toBe(0);
});

it('forbids a non-admin from changing the permissions of an admin role', function () {
    $assigner = $this->createStaffAccountWithPermissions([WebManagePermission::PERMISSIONS_ASSIGN->value]);
    $adminRole = Role::factory()->administrator()->create();
    $permission = Permission::create(['name' => 'web.manage.anything']);

    $this->actingAs($assigner)
        ->put(route(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_UPDATE, $adminRole), [
            'role_permission_ids' => [$permission->id],
        ])
        ->assertForbidden();

    expect($adminRole->permissions()->count())->toBe(0);
});

it('forbids a non-admin from granting permissions to a role they hold', function () {
    $assigner = $this->createStaffAccountWithPermissions([WebManagePermission::PERMISSIONS_ASSIGN->value]);
    $ownRole = $assigner->roles()->firstOrFail();
    $permission = Permission::create(['name' => 'web.manage.anything']);

    $this->actingAs($assigner)
        ->put(route(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_UPDATE, $ownRole), [
            'role_permission_ids' => [$permission->id],
        ])
        ->assertForbidden();

    expect($ownRole->permissions()->pluck('name')->all())->toBe([WebManagePermission::PERMISSIONS_ASSIGN->value]);
});

it('lets an administrator change the permissions of their own admin role', function () {
    $administrator = $this->adminAccount();
    $adminRole = $administrator->roles()->firstOrFail();
    $permission = Permission::create(['name' => 'web.manage.anything']);

    $this->actingAs($administrator)
        ->put(route(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_UPDATE, $adminRole), [
            'role_permission_ids' => [$permission->id],
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ROLES_INDEX));

    expect($adminRole->permissions()->pluck('name')->all())->toBe(['web.manage.anything']);
});
