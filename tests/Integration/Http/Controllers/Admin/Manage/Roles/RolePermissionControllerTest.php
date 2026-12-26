<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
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
            'role_permissions' => [],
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
    $role->permissions()->create(['permission' => 'web.manage.removed_from_code']);

    $this->actingAs($assigner)
        ->put(route(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_UPDATE, $role), [
            'role_permissions' => [WebManagePermission::BADGES_VIEW->value],
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ROLES_INDEX))
        ->assertSessionHas('success', 'Role permissions updated successfully.');

    expect($role->permissions()->pluck('permission')->all())->toBe([WebManagePermission::BADGES_VIEW->value]);
    $audit = $role->audits()->where('event', 'sync')->firstOrFail();
    expect($audit->user_id)->toBe($assigner->id)
        ->and($audit->new_values)->toBe(['permission_names' => [WebManagePermission::BADGES_VIEW->value]]);
});

it('rejects permission names that do not exist without changing the role', function () {
    $assigner = $this->createStaffAccountWithPermissions([WebManagePermission::PERMISSIONS_ASSIGN->value]);
    $role = Role::factory()->create();
    $role->permissions()->create(['permission' => WebManagePermission::BADGES_VIEW->value]);

    $this->actingAs($assigner)
        ->put(route(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_UPDATE, $role), [
            'role_permissions' => [WebManagePermission::BADGES_VIEW->value, 'web.manage.unknown'],
        ])
        ->assertSessionHasErrors('role_permissions.1');

    expect($role->permissions()->pluck('permission')->all())->toBe([WebManagePermission::BADGES_VIEW->value]);
});

it('forbids viewing or changing role permissions without the permission assign permission', function () {
    $editor = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
    $role = Role::factory()->create();

    $this->actingAs($editor)
        ->get(route(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_INDEX, $role))
        ->assertForbidden();

    $this->actingAs($editor)
        ->put(route(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_UPDATE, $role), [
            'role_permissions' => [WebManagePermission::BADGES_VIEW->value],
        ])
        ->assertForbidden();

    expect($role->permissions()->count())->toBe(0);
});

it('forbids a non-admin from changing the permissions of an admin role', function () {
    $assigner = $this->createStaffAccountWithPermissions([WebManagePermission::PERMISSIONS_ASSIGN->value]);
    $adminRole = Role::factory()->administrator()->create();

    $this->actingAs($assigner)
        ->put(route(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_UPDATE, $adminRole), [
            'role_permissions' => [WebManagePermission::BADGES_VIEW->value],
        ])
        ->assertForbidden();

    expect($adminRole->permissions()->count())->toBe(0);
});

it('forbids a non-admin from granting permissions to a role they hold', function () {
    $assigner = $this->createStaffAccountWithPermissions([WebManagePermission::PERMISSIONS_ASSIGN->value]);
    $ownRole = $assigner->roles()->firstOrFail();

    $this->actingAs($assigner)
        ->put(route(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_UPDATE, $ownRole), [
            'role_permissions' => [WebManagePermission::BADGES_VIEW->value],
        ])
        ->assertForbidden();

    expect($ownRole->permissions()->pluck('permission')->all())->toBe([WebManagePermission::PERMISSIONS_ASSIGN->value]);
});

it('lets an administrator change the permissions of their own admin role', function () {
    $administrator = $this->adminAccount();
    $adminRole = $administrator->roles()->firstOrFail();

    $this->actingAs($administrator)
        ->put(route(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_UPDATE, $adminRole), [
            'role_permissions' => [WebManagePermission::BADGES_VIEW->value],
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ROLES_INDEX));

    expect($adminRole->permissions()->pluck('permission')->all())->toBe([WebManagePermission::BADGES_VIEW->value]);
});
