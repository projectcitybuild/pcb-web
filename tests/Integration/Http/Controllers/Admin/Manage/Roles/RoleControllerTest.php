<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Role;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
});

it('orders roles by type then priority and counts members of the default role', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);
    $managerRole = $manager->roles()->firstOrFail();
    $memberRole = Role::factory()->member()->create(['role_type' => null]);
    $secondStaffRole = Role::factory()->create(['role_type' => 'staff', 'display_priority' => 2]);
    $buildRole = Role::factory()->create(['role_type' => 'build', 'display_priority' => 1]);
    $managerRole->update(['display_priority' => 1]);
    Account::factory()->count(2)->create();

    $version = $this->actingAs($manager)
        ->withHeader('X-Inertia', 'true')
        ->get(route(RoutesWebAdmin::MANAGE_ROLES_INDEX))
        ->headers->get('X-Inertia-Version');

    $roles = $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => $version,
        'X-Inertia-Partial-Component' => 'Roles/RoleList',
        'X-Inertia-Partial-Data' => 'roles',
    ])
        ->get(route(RoutesWebAdmin::MANAGE_ROLES_INDEX))
        ->assertOk()
        ->json('props.roles');

    expect(array_column($roles, 'id'))->toBe([
        $managerRole->id,
        $secondStaffRole->id,
        $buildRole->id,
        $memberRole->id,
    ]);
    expect($roles[3]['accounts_count'])->toBe(2);
});

it('forbids listing roles without the role view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_VIEW->value]);

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_ROLES_INDEX))
        ->assertForbidden();
});

it('renders the role creation form', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_ROLES_CREATE))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Roles/RoleCreate'));
});

it('creates a role and stores zero additional homes as none', function () {
    $administrator = $this->adminAccount();

    $this->actingAs($administrator)
        ->postJson(route(RoutesWebAdmin::MANAGE_ROLES_STORE), [
            'name' => 'Moderator',
            'minecraft_name' => 'moderator',
            'minecraft_display_name' => '[Mod]',
            'minecraft_hover_text' => 'Moderator',
            'additional_homes' => 0,
            'role_type' => 'staff',
            'display_priority' => 3,
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ROLES_INDEX));

    $this->assertDatabaseHas('roles', [
        'name' => 'Moderator',
        'minecraft_name' => 'moderator',
        'role_type' => 'staff',
        'display_priority' => 3,
        'additional_homes' => null,
        'is_admin' => false,
    ]);
});

it('rejects a role with a duplicate name or negative additional homes', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
    Role::factory()->create(['name' => 'Moderator']);

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_ROLES_STORE), [
            'name' => 'Moderator',
            'additional_homes' => -1,
        ])
        ->assertSessionHasErrors([
            'name' => 'The name has already been taken.',
            'additional_homes' => 'The additional homes must be greater than or equal 0.',
        ]);

    expect(Role::where('name', 'Moderator')->count())->toBe(1);
});

it('ignores an is_admin flag submitted with a role', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);

    $this->actingAs($manager)
        ->postJson(route(RoutesWebAdmin::MANAGE_ROLES_STORE), [
            'name' => 'Sneaky',
            'minecraft_display_name' => 'Sneaky',
            'minecraft_hover_text' => 'Sneaky',
            'additional_homes' => 1,
            'is_admin' => true,
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ROLES_INDEX));

    expect(Role::where('name', 'Sneaky')->value('is_admin'))->toBeFalsy();
});

it('updates a role', function () {
    $administrator = $this->adminAccount();
    $role = Role::factory()->create(['name' => 'Builder', 'additional_homes' => 2]);

    $this->actingAs($administrator)
        ->putJson(route(RoutesWebAdmin::MANAGE_ROLES_UPDATE, $role), [
            'name' => 'Senior Builder',
            'minecraft_name' => 'senior_builder',
            'minecraft_display_name' => '[SB]',
            'minecraft_hover_text' => 'Senior Builder',
            'additional_homes' => 5,
            'display_priority' => null,
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ROLES_INDEX));

    $role->refresh();
    expect($role->name)->toBe('Senior Builder')
        ->and($role->minecraft_name)->toBe('senior_builder')
        ->and($role->additional_homes)->toBe(5);
});

it('lets a non-admin save a role without setting its Minecraft group', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
    $role = Role::factory()->create(['minecraft_name' => 'builder']);
    $input = [
        'minecraft_name' => 'owner',
        'minecraft_display_name' => '[B]',
        'minecraft_hover_text' => 'Builder',
        'additional_homes' => 1,
        'display_priority' => 1,
    ];

    $this->actingAs($manager)
        ->putJson(route(RoutesWebAdmin::MANAGE_ROLES_UPDATE, $role), [...$input, 'name' => 'Renamed'])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ROLES_INDEX));
    $this->actingAs($manager)
        ->postJson(route(RoutesWebAdmin::MANAGE_ROLES_STORE), [...$input, 'name' => 'Created'])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ROLES_INDEX));

    expect($role->refresh()->name)->toBe('Renamed')
        ->and($role->minecraft_name)->toBe('builder')
        ->and(Role::where('name', 'Created')->sole()->minecraft_name)->toBeNull();
});

it('keeps the type of a staff role when a non-admin saves it', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
    $role = Role::factory()->staff()->create();

    $this->actingAs($manager)
        ->putJson(route(RoutesWebAdmin::MANAGE_ROLES_UPDATE, $role), [
            'name' => 'Renamed',
            'additional_homes' => 1,
            'role_type' => 'build',
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ROLES_INDEX));

    expect($role->refresh()->name)->toBe('Renamed')
        ->and($role->role_type)->toBe('staff');
});

it('only lets an administrator turn a role into a staff role', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
    $role = Role::factory()->create(['role_type' => 'build']);
    $input = ['name' => 'Helper', 'minecraft_name' => 'helper', 'additional_homes' => 1, 'role_type' => 'staff'];

    $this->actingAs($manager)
        ->putJson(route(RoutesWebAdmin::MANAGE_ROLES_UPDATE, $role), $input)
        ->assertJsonValidationErrors(['role_type' => 'Only administrators can make this a staff role.']);
    expect($role->refresh()->role_type)->toBe('build');

    $this->actingAs($this->adminAccount())
        ->putJson(route(RoutesWebAdmin::MANAGE_ROLES_UPDATE, $role), $input)
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ROLES_INDEX));
    expect($role->refresh()->role_type)->toBe('staff');
});

it('forbids changing roles without the role edit permission', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);
    $role = Role::factory()->create(['name' => 'Builder']);

    $this->actingAs($viewer)
        ->put(route(RoutesWebAdmin::MANAGE_ROLES_UPDATE, $role), [
            'name' => 'Renamed',
            'additional_homes' => 1,
        ])
        ->assertForbidden();

    $this->actingAs($viewer)
        ->delete(route(RoutesWebAdmin::MANAGE_ROLES_DESTROY, $role))
        ->assertForbidden();

    expect($role->fresh()->name)->toBe('Builder');
});

it('deletes a role that has no Discord mapping', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
    $role = Role::factory()->create();

    $this->actingAs($manager)
        ->delete(route(RoutesWebAdmin::MANAGE_ROLES_DESTROY, $role))
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ROLES_INDEX))
        ->assertSessionHas('success', 'Role deleted successfully.');

    $this->assertModelMissing($role);
});

it('forbids a non-admin from deleting a role with staff powers', function (Closure $createRole) {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
    $role = $createRole();

    $this->actingAs($manager)
        ->delete(route(RoutesWebAdmin::MANAGE_ROLES_DESTROY, $role))
        ->assertForbidden();

    $this->assertModelExists($role);
})->with([
    'staff role without permissions' => [fn () => Role::factory()->staff()->create(['name' => 'helper'])],
    'other role with a permission' => [function () {
        $role = Role::factory()->architect()->create();
        $role->permissions()->create(['permission' => WebManagePermission::BADGES_VIEW->value]);

        return $role;
    }],
]);

it('forbids a non-admin from changing or deleting an admin role', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
    $adminRole = Role::factory()->administrator()->create();

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_ROLES_UPDATE, $adminRole), [
            'name' => 'Renamed',
            'minecraft_name' => 'renamed',
            'additional_homes' => 1,
            'display_priority' => null,
        ])
        ->assertForbidden();

    $this->actingAs($manager)
        ->delete(route(RoutesWebAdmin::MANAGE_ROLES_DESTROY, $adminRole))
        ->assertForbidden();

    $this->assertModelExists($adminRole);
    expect($adminRole->fresh()->name)->toBe('administrator');
});
