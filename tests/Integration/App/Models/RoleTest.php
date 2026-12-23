<?php

use App\Domains\Permissions\UseCases\UpdateRolePermissions;
use App\Models\Role;

it('deletes the permissions of a deleted role', function () {
    $role = Role::factory()->create();
    $permission = $role->permissions()->create(['permission' => 'web.manage.roles.view']);

    $role->delete();

    $this->assertModelMissing($permission);
});

it('audits permission changes as the names of removed and added permissions', function () {
    config(['audit.console' => true]);
    $role = Role::factory()->create();
    $role->permissions()->createMany([
        ['permission' => 'web.manage.roles.view'],
        ['permission' => 'web.manage.roles.edit'],
    ]);

    app(UpdateRolePermissions::class)->execute($role, ['web.manage.roles.view', 'web.manage.badges.view']);

    $audit = $role->audits()->where('event', 'sync')->sole();
    expect($audit->old_values)->toBe(['permission_names' => ['web.manage.roles.edit']]);
    expect($audit->new_values)->toBe(['permission_names' => ['web.manage.badges.view']]);
});

it('does not audit saving the permissions a role already has', function () {
    config(['audit.console' => true]);
    $role = Role::factory()->create();
    $role->permissions()->create(['permission' => 'web.manage.roles.view']);

    app(UpdateRolePermissions::class)->execute($role, ['web.manage.roles.view']);

    expect($role->audits()->where('event', 'sync')->exists())->toBeFalse();
});
