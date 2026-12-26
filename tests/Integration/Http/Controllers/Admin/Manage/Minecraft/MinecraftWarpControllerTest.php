<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\MinecraftWarp;
use App\Models\MinecraftWorld;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

const ADMIN_WARP_WORLD_UUID = 'b2c3d4e5-6f70-4b8c-9d0e-1f2a3b4c5d6e';

beforeEach(function () {
    $this->world = MinecraftWorld::factory()->create(['uuid' => ADMIN_WARP_WORLD_UUID]);
});

function adminWarpPayload(array $overrides = []): array
{
    return [
        'name' => 'arena',
        'world_uuid' => ADMIN_WARP_WORLD_UUID,
        'x' => 10,
        'y' => 64,
        'z' => -5,
        'pitch' => 1.5,
        'yaw' => 90,
        ...$overrides,
    ];
}

describe('index', function () {
    it('sorts warps by the name of their world', function () {
        $staff = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_VIEW->value]);
        MinecraftWarp::factory()->for(MinecraftWorld::factory()->create(['name' => 'b_world']), 'world')->create(['name' => 'second']);
        MinecraftWarp::factory()->for(MinecraftWorld::factory()->create(['name' => 'a_world']), 'world')->create(['name' => 'first']);

        $this->actingAs($staff)
            ->get(route(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_INDEX, ['sort' => 'world_name', 'direction' => 'asc']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('warps.data.0.world_name', 'a_world')
                ->where('warps.data.1.world_name', 'b_world')));
    });

    it('forbids staff without the warps view permission', function () {
        $staff = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_VIEW->value]);

        $this->actingAs($staff)
            ->getJson(route(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_INDEX))
            ->assertForbidden();
    });

    it('lists warps sorted by the requested column', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_VIEW->value]);
        $zoo = MinecraftWarp::factory()->create(['name' => 'zoo']);
        $arena = MinecraftWarp::factory()->create(['name' => 'arena']);

        $this->actingAs($viewer)
            ->getJson(route(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_INDEX, ['sort' => 'name', 'direction' => 'desc']))
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.id', $zoo->id)
            ->assertJsonPath('data.1.id', $arena->id);
    });
});

describe('create', function () {
    it('renders the create page for editors', function () {
        config(['inertia.ssr.enabled' => false]);
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_EDIT->value]);

        $this->actingAs($editor)
            ->get(route('manage.minecraft.warps.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Warps/WarpCreate'));
    });

    it('forbids staff without the warps edit permission', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_VIEW->value]);

        $this->actingAs($viewer)
            ->get(route('manage.minecraft.warps.create'))
            ->assertForbidden();
    });
});

describe('store', function () {
    it('creates a warp', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_EDIT->value]);

        $this->actingAs($editor)
            ->post(route('manage.minecraft.warps.store'), adminWarpPayload())
            ->assertRedirectToRoute(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_INDEX->value)
            ->assertSessionHas('success', 'Warp created successfully.');

        $this->assertDatabaseHas(MinecraftWarp::class, [
            'name' => 'arena',
            'world_id' => $this->world->id,
            'x' => 10,
            'y' => 64,
            'z' => -5,
            'pitch' => 1.5,
            'yaw' => 90,
        ]);
    });

    it('rejects a world that is not known, without adding it', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_EDIT->value]);

        $this->actingAs($editor)
            ->post(route('manage.minecraft.warps.store'), adminWarpPayload(['world_uuid' => fake()->uuid()]))
            ->assertSessionHasErrors('world_uuid');

        expect(MinecraftWarp::count())->toBe(0)
            ->and(MinecraftWorld::count())->toBe(1);
    });

    it('forbids staff without the warps edit permission', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_VIEW->value]);

        $this->actingAs($viewer)
            ->post(route('manage.minecraft.warps.store'), adminWarpPayload())
            ->assertForbidden();

        expect(MinecraftWarp::count())->toBe(0);
    });

    it('rejects a duplicate warp name', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_EDIT->value]);
        MinecraftWarp::factory()->create(['name' => 'arena']);

        $this->actingAs($editor)
            ->post(route('manage.minecraft.warps.store'), adminWarpPayload())
            ->assertSessionHasErrors(['name' => 'The name has already been taken.']);

        expect(MinecraftWarp::count())->toBe(1);
    });

    it('ignores attributes outside the validated fields', function () {
        $this->travelTo('2026-06-01 12:00:00');
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_EDIT->value]);

        $this->actingAs($editor)
            ->post(route('manage.minecraft.warps.store'), adminWarpPayload(['created_at' => '2000-01-01 00:00:00']))
            ->assertSessionHasNoErrors();

        expect(MinecraftWarp::where('name', 'arena')->sole()->created_at->toDateTimeString())
            ->toBe('2026-06-01 12:00:00');
    });
});

describe('update', function () {
    it('updates a warp', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_EDIT->value]);
        $warp = MinecraftWarp::factory()->create(['name' => 'arena']);

        $this->actingAs($editor)
            ->put(route('manage.minecraft.warps.update', $warp), adminWarpPayload([
                'name' => 'colosseum',
            ]))
            ->assertRedirectToRoute(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_INDEX->value)
            ->assertSessionHas('success', 'Warp updated successfully.');

        $this->assertDatabaseHas(MinecraftWarp::class, [
            'id' => $warp->id,
            'name' => 'colosseum',
            'world_id' => $this->world->id,
        ]);
    });

    it('allows keeping the same name', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_EDIT->value]);
        $warp = MinecraftWarp::factory()->create(['name' => 'arena']);

        $this->actingAs($editor)
            ->put(route('manage.minecraft.warps.update', $warp), adminWarpPayload())
            ->assertSessionHasNoErrors();

        expect($warp->refresh()->world_id)->toBe($this->world->id);
    });

    it('forbids staff without the warps edit permission', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_VIEW->value]);
        $warp = MinecraftWarp::factory()->create(['name' => 'arena']);

        $this->actingAs($viewer)
            ->put(route('manage.minecraft.warps.update', $warp), adminWarpPayload(['name' => 'hijacked']))
            ->assertForbidden();

        expect($warp->refresh()->name)->toBe('arena');
    });
});

describe('edit', function () {
    it('forbids staff without the warps edit permission', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_VIEW->value]);
        $warp = MinecraftWarp::factory()->create();

        $this->actingAs($viewer)
            ->get(route(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_EDIT, $warp))
            ->assertForbidden();
    });
});

describe('destroy', function () {
    it('deletes a warp', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_EDIT->value]);
        $warp = MinecraftWarp::factory()->create(['name' => 'arena']);

        $this->actingAs($editor)
            ->delete(route('manage.minecraft.warps.destroy', $warp))
            ->assertRedirectToRoute(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_INDEX->value)
            ->assertSessionHas('success', 'Warp arena deleted successfully.');

        $this->assertModelMissing($warp);
    });

    it('forbids staff without the warps edit permission', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_VIEW->value]);
        $warp = MinecraftWarp::factory()->create();

        $this->actingAs($viewer)
            ->delete(route('manage.minecraft.warps.destroy', $warp))
            ->assertForbidden();

        $this->assertModelExists($warp);
    });
});
