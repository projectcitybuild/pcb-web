<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerTeleport;
use App\Models\MinecraftPlayerWorldTime;
use App\Models\MinecraftWarp;
use App\Models\MinecraftWorld;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

const ADMIN_WORLD_UUID = '91e0e875-507b-4ed9-bfc5-e925ad9863fc';

function adminWorldPayload(array $overrides = []): array
{
    return [
        'name' => 'Survival World',
        'uuid' => ADMIN_WORLD_UUID,
        ...$overrides,
    ];
}

describe('index', function () {
    it('forbids staff without the worlds view permission', function () {
        $staff = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_VIEW->value]);

        $this->actingAs($staff)
            ->getJson(route(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_INDEX))
            ->assertForbidden();
    });

    it('lists worlds sorted by the requested column', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_VIEW->value]);
        $survival = MinecraftWorld::factory()->create(['name' => 'Survival']);
        $creative = MinecraftWorld::factory()->create(['name' => 'Creative']);

        $this->actingAs($viewer)
            ->getJson(route(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_INDEX, ['sort' => 'name', 'direction' => 'desc']))
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.id', $survival->id)
            ->assertJsonPath('data.1.id', $creative->id);
    });
});

describe('create', function () {
    it('renders the create page for editors', function () {
        config(['inertia.ssr.enabled' => false]);
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_EDIT->value]);

        $this->actingAs($editor)
            ->get(route('manage.minecraft.worlds.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Worlds/WorldCreate'));
    });

    it('forbids staff without the worlds edit permission', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_VIEW->value]);

        $this->actingAs($viewer)
            ->get(route('manage.minecraft.worlds.create'))
            ->assertForbidden();
    });
});

describe('store', function () {
    it('creates a world with a lowercase UUID', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_EDIT->value]);

        $this->actingAs($editor)
            ->post(route('manage.minecraft.worlds.store'), adminWorldPayload(['uuid' => strtoupper(ADMIN_WORLD_UUID)]))
            ->assertRedirectToRoute(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_INDEX->value)
            ->assertSessionHas('success', 'World created successfully.');

        $world = MinecraftWorld::sole();
        expect($world->name)->toBe('Survival World')
            ->and($world->uuid)->toBe(ADMIN_WORLD_UUID);
    });

    it('forbids staff without the worlds edit permission', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_VIEW->value]);

        $this->actingAs($viewer)
            ->post(route('manage.minecraft.worlds.store'), adminWorldPayload())
            ->assertForbidden();

        expect(MinecraftWorld::count())->toBe(0);
    });

    it('requires a name and UUID', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_EDIT->value]);

        $this->actingAs($editor)
            ->post(route('manage.minecraft.worlds.store'), [])
            ->assertSessionHasErrors(['name', 'uuid']);
    });

    it('rejects an invalid UUID', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_EDIT->value]);

        $this->actingAs($editor)
            ->post(route('manage.minecraft.worlds.store'), adminWorldPayload(['uuid' => 'world_nether']))
            ->assertSessionHasErrors('uuid');

        expect(MinecraftWorld::count())->toBe(0);
    });

    it('rejects a name or UUID that is already mapped', function (string $field, array $existing) {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_EDIT->value]);
        MinecraftWorld::factory()->create($existing);

        $this->actingAs($editor)
            ->post(route('manage.minecraft.worlds.store'), adminWorldPayload())
            ->assertSessionHasErrors([$field => "The {$field} has already been taken."]);

        expect(MinecraftWorld::count())->toBe(1);
    })->with([
        'name' => ['name', ['name' => 'Survival World']],
        'uuid' => ['uuid', ['uuid' => ADMIN_WORLD_UUID]],
    ]);
});

describe('edit', function () {
    it('renders the world for editors', function () {
        config(['inertia.ssr.enabled' => false]);
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_EDIT->value]);
        $world = MinecraftWorld::factory()->create();

        $this->actingAs($editor)
            ->get(route(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_EDIT, $world))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Worlds/WorldEdit')
                ->where('world.id', $world->id)
                ->where('world.name', $world->name)
                ->where('world.uuid', $world->uuid)
            );
    });

    it('forbids staff without the worlds edit permission', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_VIEW->value]);
        $world = MinecraftWorld::factory()->create();

        $this->actingAs($viewer)
            ->get(route(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_EDIT, $world))
            ->assertForbidden();
    });
});

describe('update', function () {
    it('renames a world while keeping its UUID', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_EDIT->value]);
        $world = MinecraftWorld::factory()->create(['uuid' => ADMIN_WORLD_UUID]);

        $this->actingAs($editor)
            ->put(route('manage.minecraft.worlds.update', $world), adminWorldPayload(['name' => 'Renamed']))
            ->assertRedirectToRoute(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_INDEX->value)
            ->assertSessionHas('success', 'World updated successfully.');

        expect($world->refresh()->name)->toBe('Renamed')
            ->and($world->uuid)->toBe(ADMIN_WORLD_UUID);
    });

    it('forbids staff without the worlds edit permission', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_VIEW->value]);
        $world = MinecraftWorld::factory()->create(['name' => 'Original']);

        $this->actingAs($viewer)
            ->put(route('manage.minecraft.worlds.update', $world), adminWorldPayload())
            ->assertForbidden();

        expect($world->refresh()->name)->toBe('Original');
    });
});

describe('placeholder name', function () {
    it('follows a corrected UUID', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_EDIT->value]);
        $world = MinecraftWorld::factory()->unnamed()->create();

        $this->actingAs($editor)
            ->put(route('manage.minecraft.worlds.update', $world), ['name' => $world->name, 'uuid' => ADMIN_WORLD_UUID])
            ->assertSessionHasNoErrors();

        expect($world->refresh()->name)->toBe('Unnamed world '.ADMIN_WORLD_UUID);
    });
});

describe('destroy', function () {
    it('deletes a world', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_EDIT->value]);
        $world = MinecraftWorld::factory()->create(['name' => 'Old World']);

        $this->actingAs($editor)
            ->delete(route('manage.minecraft.worlds.destroy', $world))
            ->assertRedirectToRoute(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_INDEX->value)
            ->assertSessionHas('success', 'World Old World deleted successfully.');

        $this->assertModelMissing($world);
    });

    it('only removes the name of a world that is in use', function (Closure $record) {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_EDIT->value]);
        $world = MinecraftWorld::factory()->create(['name' => 'Old World']);
        $record($world);

        $this->actingAs($editor)
            ->delete(route('manage.minecraft.worlds.destroy', $world))
            ->assertRedirectToRoute(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_INDEX->value)
            ->assertSessionHas('success', 'World Old World is in use, so only its name was removed.');

        expect($world->refresh()->name)->toBe('Unnamed world '.$world->uuid);
    })->with([
        'a home' => [fn (MinecraftWorld $world) => MinecraftHome::factory()->for(MinecraftPlayer::factory(), 'player')->for($world, 'world')->create()],
        'a warp' => [fn (MinecraftWorld $world) => MinecraftWarp::factory()->for($world, 'world')->create()],
        'play time' => [fn (MinecraftWorld $world) => MinecraftPlayerWorldTime::factory()->for($world, 'world')->create()],
        'a last location' => [fn (MinecraftWorld $world) => MinecraftPlayer::factory()->create(['last_location_world_id' => $world->id])],
        'a teleport origin' => [fn (MinecraftWorld $world) => MinecraftPlayerTeleport::factory()->for($world, 'fromWorld')->create()],
        'a teleport destination' => [fn (MinecraftWorld $world) => MinecraftPlayerTeleport::factory()->for($world, 'toWorld')->create()],
    ]);

    it('forbids staff without the worlds edit permission', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::WORLDS_VIEW->value]);
        $world = MinecraftWorld::factory()->create();

        $this->actingAs($viewer)
            ->delete(route('manage.minecraft.worlds.destroy', $world))
            ->assertForbidden();

        $this->assertModelExists($world);
    });
});
