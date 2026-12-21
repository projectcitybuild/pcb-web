<?php

use App\Core\Domains\Discord\Jobs\SyncDiscordRoleJob;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\DiscordRoleMapping;
use App\Models\ExternalAccount;
use App\Models\Role;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
});

it('lists roles and only the mappings of the configured guild', function () {
    config(['services.discord.guild_id' => '987654321098765432']);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);
    $role = Role::factory()->create(['name' => 'Architect']);
    $mapping = DiscordRoleMapping::factory()->create([
        'guild_id' => '987654321098765432',
        'role_id' => $role->id,
        'discord_role_id' => '234567890123456789',
        'enabled' => false,
    ]);
    DiscordRoleMapping::factory()->create(['guild_id' => '876543210987654321']);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_INDEX))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Discord/DiscordRoleMappingList')
            ->where('guild_id', '987654321098765432')
            ->where('guild_configured', true)
            ->where('roles', fn ($roles) => collect($roles)->contains(['id' => $role->id, 'name' => 'Architect']))
            ->where('mappings', [[
                'id' => $mapping->id,
                'role_id' => $role->id,
                'role_name' => 'Architect',
                'discord_role_id' => '234567890123456789',
                'enabled' => false,
            ]])
        );
});

it('hides every mapping when the Discord guild is not configured', function (?string $guildId) {
    config(['services.discord.guild_id' => $guildId]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);
    DiscordRoleMapping::factory()->create(['guild_id' => '987654321098765432']);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_INDEX))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('guild_id', null)
            ->where('guild_configured', false)
            ->where('mappings', [])
        );
})->with([
    'missing guild' => [null],
    'malformed guild' => ['not-a-snowflake'],
]);

it('forbids listing mappings without the role view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_VIEW->value]);

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_INDEX))
        ->assertForbidden();
});

it('refuses to create a mapping while the Discord guild is not configured', function () {
    config(['services.discord.guild_id' => null]);
    Bus::fake([SyncDiscordRoleJob::class]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
    $role = Role::factory()->create();

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_STORE), [
            'role_id' => $role->id,
            'discord_role_id' => '234567890123456789',
        ])
        ->assertServiceUnavailable();

    expect(DiscordRoleMapping::count())->toBe(0);
    Bus::assertNotDispatched(SyncDiscordRoleJob::class);
});

it('rejects mapping a role or Discord role that is already mapped in the guild', function () {
    config(['services.discord.guild_id' => '987654321098765432']);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
    $existing = DiscordRoleMapping::factory()->create([
        'guild_id' => '987654321098765432',
        'discord_role_id' => '234567890123456789',
    ]);

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_STORE), [
            'role_id' => $existing->role_id,
            'discord_role_id' => '234567890123456789',
        ])
        ->assertSessionHasErrors([
            'role_id' => 'The role id has already been taken.',
            'discord_role_id' => 'The discord role id has already been taken.',
        ]);

    expect(DiscordRoleMapping::count())->toBe(1);
});

it('forbids creating a mapping without the role edit permission', function () {
    config(['services.discord.guild_id' => '987654321098765432']);
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);
    $role = Role::factory()->create();

    $this->actingAs($viewer)
        ->post(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_STORE), [
            'role_id' => $role->id,
            'discord_role_id' => '234567890123456789',
        ])
        ->assertForbidden();

    expect(DiscordRoleMapping::count())->toBe(0);
});

it('does not resync Discord roles when the enabled state is unchanged', function (mixed $enabled) {
    config(['services.discord.guild_id' => '987654321098765432']);
    Bus::fake([SyncDiscordRoleJob::class]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
    ExternalAccount::factory()->create();
    $mapping = DiscordRoleMapping::factory()->create([
        'guild_id' => '987654321098765432',
        'enabled' => true,
    ]);

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_UPDATE, $mapping), ['enabled' => $enabled])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_INDEX))
        ->assertSessionHas('success', 'Discord role mapping updated successfully.');

    expect($mapping->fresh()->enabled)->toBeTrue();
    Bus::assertNotDispatched(SyncDiscordRoleJob::class);
})->with([
    'boolean' => [true],
    'form string' => ['1'],
    'integer' => [1],
]);

it('requires an enabled flag when updating a mapping', function () {
    config(['services.discord.guild_id' => '987654321098765432']);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
    $mapping = DiscordRoleMapping::factory()->create(['guild_id' => '987654321098765432']);

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_UPDATE, $mapping), [])
        ->assertSessionHasErrors(['enabled' => 'The enabled field is required.']);
});

it('does not update a mapping from another guild', function () {
    config(['services.discord.guild_id' => '987654321098765432']);
    Bus::fake([SyncDiscordRoleJob::class]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
    $mapping = DiscordRoleMapping::factory()->create([
        'guild_id' => '876543210987654321',
        'enabled' => true,
    ]);

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_UPDATE, $mapping), ['enabled' => false])
        ->assertNotFound();

    expect($mapping->fresh()->enabled)->toBeTrue();
    Bus::assertNotDispatched(SyncDiscordRoleJob::class);
});

it('forbids updating a mapping without the role edit permission', function () {
    config(['services.discord.guild_id' => '987654321098765432']);
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);
    $mapping = DiscordRoleMapping::factory()->create([
        'guild_id' => '987654321098765432',
        'enabled' => true,
    ]);

    $this->actingAs($viewer)
        ->put(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_UPDATE, $mapping), ['enabled' => false])
        ->assertForbidden();

    expect($mapping->fresh()->enabled)->toBeTrue();
});
