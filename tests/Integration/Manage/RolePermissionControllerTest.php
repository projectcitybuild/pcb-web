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
