<?php

use App\Domains\Permissions\UseCases\UpdateRolePermissions;
use App\Models\Role;

it('scopes roles to the default role', function () {
    $default = Role::factory()->member()->create();
    Role::factory()->create();

    expect(Role::whereDefault()->pluck('id')->all())->toBe([$default->id]);
});

it('scopes roles to build and trust types', function () {
    $build = Role::factory()->architect()->create();
    $trust = Role::factory()->create(['role_type' => 'trust']);
    Role::factory()->staff()->create();

    expect(Role::whereBuildType()->pluck('id')->all())->toBe([$build->id]);
    expect(Role::whereTrustType()->pluck('id')->all())->toBe([$trust->id]);
});

it('finds the donor role by its name', function () {
    Role::factory()->create();
    $donor = Role::factory()->donor()->create();

    expect(Role::getDonorOrThrow()->is($donor))->toBeTrue();
});

it('throws when the donor role is missing', function () {
    Role::factory()->create();

    expect(fn () => Role::getDonorOrThrow())->toThrow(RuntimeException::class, 'Could not find donor role');
});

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
