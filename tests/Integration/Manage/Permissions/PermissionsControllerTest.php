<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Permission;
use App\Models\Role;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('lists permissions alphabetically by default', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PERMISSIONS_VIEW->value]);
    Permission::create(['name' => 'zzz.last']);
    Permission::create(['name' => 'aaa.first']);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_PERMISSIONS_INDEX))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Permissions/PermissionList')
            ->where('permissions.0.name', 'aaa.first')
            ->where('permissions', fn ($permissions) => collect($permissions)->last()['name'] === 'zzz.last')
        );
});

it('forbids listing permissions without the permission view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_PERMISSIONS_INDEX))
        ->assertForbidden();
});

it('renders the permission creation form', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PERMISSIONS_EDIT->value]);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_PERMISSIONS_CREATE))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Permissions/PermissionCreate'));
});

it('creates a permission', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PERMISSIONS_EDIT->value]);

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_PERMISSIONS_STORE), ['name' => 'web.manage.new'])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_PERMISSIONS_INDEX))
        ->assertSessionHas('success', 'Permission created successfully.');

    $this->assertDatabaseHas('permissions', ['name' => 'web.manage.new']);
});

it('renames a permission and allows keeping its own name', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PERMISSIONS_EDIT->value]);
    $permission = Permission::create(['name' => 'web.manage.old']);

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_PERMISSIONS_UPDATE, $permission), ['name' => 'web.manage.old'])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_PERMISSIONS_INDEX));

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_PERMISSIONS_UPDATE, $permission), ['name' => 'web.manage.renamed'])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_PERMISSIONS_INDEX))
        ->assertSessionHas('success', 'Permission updated successfully.');

    expect($permission->fresh()->name)->toBe('web.manage.renamed');
});

it('rejects renaming a permission to a name that is already taken', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PERMISSIONS_EDIT->value]);
    $permission = Permission::create(['name' => 'web.manage.old']);

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_PERMISSIONS_UPDATE, $permission), ['name' => WebManagePermission::PERMISSIONS_EDIT->value])
        ->assertSessionHasErrors(['name' => 'The name has already been taken.']);

    expect($permission->fresh()->name)->toBe('web.manage.old');
});

it('deletes a permission and revokes it from every role', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::PERMISSIONS_EDIT->value]);
    $permission = Permission::create(['name' => 'web.manage.doomed']);
    $role = Role::factory()->create();
    $role->permissions()->attach($permission);

    $this->actingAs($manager)
        ->delete(route(RoutesWebAdmin::MANAGE_PERMISSIONS_DESTROY, $permission))
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_PERMISSIONS_INDEX))
        ->assertSessionHas('success', 'Permission deleted successfully.');

    $this->assertModelMissing($permission);
    expect($role->permissions()->count())->toBe(0);
});

it('forbids changing permissions without the permission edit permission', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::PERMISSIONS_VIEW->value]);
    $permission = Permission::create(['name' => 'web.manage.kept']);

    $this->actingAs($viewer)
        ->put(route(RoutesWebAdmin::MANAGE_PERMISSIONS_UPDATE, $permission), ['name' => 'web.manage.renamed'])
        ->assertForbidden();

    $this->actingAs($viewer)
        ->delete(route(RoutesWebAdmin::MANAGE_PERMISSIONS_DESTROY, $permission))
        ->assertForbidden();

    expect($permission->fresh()->name)->toBe('web.manage.kept');
});
