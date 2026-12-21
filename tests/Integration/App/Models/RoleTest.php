<?php

use App\Models\Permission;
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

it('links permissions and roles through the same pivot in both directions', function () {
    $role = Role::factory()->create();
    $permission = Permission::create(['name' => 'web.manage.roles.view']);
    Permission::create(['name' => 'web.manage.roles.edit']);

    $role->permissions()->attach($permission->id);

    expect($permission->roles()->pluck('roles.id')->all())->toBe([$role->id]);
    expect($role->permissions()->pluck('permissions.id')->all())->toBe([$permission->id]);
});

it('audits permission syncs as the names of removed and added permissions', function () {
    config(['audit.console' => true]);
    $role = Role::factory()->create();
    $kept = Permission::create(['name' => 'web.manage.roles.view']);
    $removed = Permission::create(['name' => 'web.manage.roles.edit']);
    $added = Permission::create(['name' => 'web.manage.badges.view']);
    $role->permissions()->attach([$kept->id, $removed->id]);

    $role->auditSync('permissions', [$kept->id, $added->id], true, ['permissions.id', 'permissions.name']);

    $audit = $role->audits()->where('event', 'sync')->sole();
    expect($audit->old_values)->toBe(['permission_names' => ['web.manage.roles.edit']]);
    expect($audit->new_values)->toBe(['permission_names' => ['web.manage.badges.view']]);
});
