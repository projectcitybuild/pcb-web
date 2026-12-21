<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\MinecraftWarp;
use Illuminate\Support\Facades\Route;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

function adminWarpPayload(array $overrides = []): array
{
    return [
        'name' => 'arena',
        'world' => 'survival',
        'x' => 10,
        'y' => 64,
        'z' => -5,
        'pitch' => 1.5,
        'yaw' => 90,
        ...$overrides,
    ];
}

describe('index', function () {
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
            'world' => 'survival',
            'x' => 10,
            'y' => 64,
            'z' => -5,
            'pitch' => 1.5,
            'yaw' => 90,
        ]);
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
                'world' => 'creative',
            ]))
            ->assertRedirectToRoute(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_INDEX->value)
            ->assertSessionHas('success', 'Warp updated successfully.');

        $this->assertDatabaseHas(MinecraftWarp::class, [
            'id' => $warp->id,
            'name' => 'colosseum',
            'world' => 'creative',
        ]);
    });

    it('allows keeping the same name', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_EDIT->value]);
        $warp = MinecraftWarp::factory()->create(['name' => 'arena']);

        $this->actingAs($editor)
            ->put(route('manage.minecraft.warps.update', $warp), adminWarpPayload(['world' => 'creative']))
            ->assertSessionHasNoErrors();

        expect($warp->refresh()->world)->toBe('creative');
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

it('has no warp detail route', function () {
    $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_VIEW->value]);
    $warp = MinecraftWarp::factory()->create();

    expect(Route::has('manage.minecraft.warps.show'))->toBeFalse();
    $this->actingAs($editor)
        ->get('/manage/minecraft/warps/'.$warp->getRouteKey())
        ->assertStatus(405);
});
