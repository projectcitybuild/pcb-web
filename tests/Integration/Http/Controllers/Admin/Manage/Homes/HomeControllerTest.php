<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftWorld;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

const ADMIN_HOME_WORLD_UUID = 'a1b2c3d4-5e6f-4a7b-8c9d-0e1f2a3b4c5d';

beforeEach(function () {
    $this->world = MinecraftWorld::factory()->create(['uuid' => ADMIN_HOME_WORLD_UUID]);
});

function adminHomePayload(array $overrides = []): array
{
    return [
        'name' => 'base',
        'player_uuid' => MinecraftUUID::random()->full(),
        'player_alias' => 'HomeOwner',
        'world_uuid' => ADMIN_HOME_WORLD_UUID,
        'x' => 10,
        'y' => 64,
        'z' => -5,
        'pitch' => 1.5,
        'yaw' => 90,
        ...$overrides,
    ];
}

it('redirects guests to the login page', function () {
    $this->get(route(RoutesWebAdmin::MANAGE_HOMES_INDEX))
        ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN->value);
});

describe('index', function () {
    it('forbids staff without the homes view permission', function () {
        $staff = $this->createStaffAccountWithPermissions([WebManagePermission::WARPS_VIEW->value]);

        $this->actingAs($staff)
            ->getJson(route(RoutesWebAdmin::MANAGE_HOMES_INDEX))
            ->assertForbidden();
    });

    it('lists homes with their players sorted by the requested column', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_VIEW->value]);
        $player = MinecraftPlayer::factory()->create(['alias' => 'Owner']);
        $zoo = MinecraftHome::factory()->for($player, 'player')->create(['name' => 'zoo']);
        $base = MinecraftHome::factory()->for($player, 'player')->create(['name' => 'base']);

        $this->actingAs($viewer)
            ->getJson(route(RoutesWebAdmin::MANAGE_HOMES_INDEX, ['sort' => 'name', 'direction' => 'asc']))
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.id', $base->id)
            ->assertJsonPath('data.0.player.alias', 'Owner')
            ->assertJsonPath('data.1.id', $zoo->id);
    });
});

describe('create', function () {
    it('renders the create page for editors', function () {
        config(['inertia.ssr.enabled' => false]);
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_EDIT->value]);

        $this->actingAs($editor)
            ->get(route(RoutesWebAdmin::MANAGE_HOMES_CREATE))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Homes/HomeCreate'));
    });

    it('forbids staff without the homes edit permission', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_VIEW->value]);

        $this->actingAs($viewer)
            ->get(route(RoutesWebAdmin::MANAGE_HOMES_CREATE))
            ->assertForbidden();
    });
});

describe('store', function () {
    it('creates a home and the player when the uuid is unknown', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_EDIT->value]);
        $uuid = MinecraftUUID::random();

        $this->actingAs($editor)
            ->post(route(RoutesWebAdmin::MANAGE_HOMES_STORE), adminHomePayload([
                'player_uuid' => $uuid->full(),
                'player_alias' => 'NewOwner',
            ]))
            ->assertRedirectToRoute(RoutesWebAdmin::MANAGE_HOMES_INDEX->value)
            ->assertSessionHas('success', 'Home created successfully.');

        $player = MinecraftPlayer::whereUuid($uuid)->sole();
        expect($player->alias)->toBe('NewOwner');
        $this->assertDatabaseHas(MinecraftHome::class, [
            'player_id' => $player->id,
            'name' => 'base',
            'world_id' => $this->world->id,
            'x' => 10,
            'y' => 64,
            'z' => -5,
        ]);
    });

    it('forbids staff without the homes edit permission', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_VIEW->value]);

        $this->actingAs($viewer)
            ->post(route(RoutesWebAdmin::MANAGE_HOMES_STORE), adminHomePayload())
            ->assertForbidden();

        expect(MinecraftHome::count())->toBe(0);
    });

    it('rejects a home name containing spaces', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_EDIT->value]);

        $this->actingAs($editor)
            ->post(route(RoutesWebAdmin::MANAGE_HOMES_STORE), adminHomePayload(['name' => 'my base']))
            ->assertSessionHasErrors(['name' => 'The name may only contain letters, numbers, dashes and underscores.']);

        expect(MinecraftHome::count())->toBe(0);
    });

    it('rejects an invalid player uuid', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_EDIT->value]);

        $this->actingAs($editor)
            ->post(route(RoutesWebAdmin::MANAGE_HOMES_STORE), adminHomePayload(['player_uuid' => 'nope']))
            ->assertSessionHasErrors(['player_uuid' => 'nope is not a valid Minecraft UUID']);

        expect(MinecraftHome::count())->toBe(0);
    });

    it('allows a name another player already uses', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_EDIT->value]);
        MinecraftHome::factory()->for(MinecraftPlayer::factory(), 'player')->create(['name' => 'base']);
        $owner = MinecraftPlayer::factory()->create();

        $this->actingAs($editor)
            ->post(route(RoutesWebAdmin::MANAGE_HOMES_STORE), adminHomePayload(['player_uuid' => $owner->uuid]))
            ->assertSessionHasNoErrors();

        expect(MinecraftHome::where('player_id', $owner->id)->pluck('name')->all())->toBe(['base']);
    });

    it('rejects a name the same player already uses', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_EDIT->value]);
        $owner = MinecraftPlayer::factory()->create();
        MinecraftHome::factory()->for($owner, 'player')->create(['name' => 'base']);

        $this->actingAs($editor)
            ->post(route(RoutesWebAdmin::MANAGE_HOMES_STORE), adminHomePayload([
                'player_uuid' => MinecraftUUID::tryParse($owner->uuid)->full(),
            ]))
            ->assertSessionHasErrors(['name' => 'The name has already been taken.']);

        expect(MinecraftHome::where('player_id', $owner->id)->count())->toBe(1);
    });

    it('reports the home limit as a validation error', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_EDIT->value]);
        $player = MinecraftPlayer::factory()->create();
        MinecraftHome::factory()->for($player, 'player')->create(['name' => 'first']);

        $this->actingAs($editor)
            ->post(route(RoutesWebAdmin::MANAGE_HOMES_STORE), adminHomePayload([
                'name' => 'second',
                'player_uuid' => $player->uuid,
            ]))
            ->assertSessionHasErrors(['error' => 'You cannot create more than 1 homes']);

        expect(MinecraftHome::where('player_id', $player->id)->count())->toBe(1);
    });
});

describe('edit', function () {
    it('renders the edit page for editors', function () {
        config(['inertia.ssr.enabled' => false]);
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_EDIT->value]);
        $home = MinecraftHome::factory()->for(MinecraftPlayer::factory(), 'player')->create(['name' => 'base']);

        $this->actingAs($editor)
            ->get(route(RoutesWebAdmin::MANAGE_HOMES_EDIT, $home))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Homes/HomeEdit')
                ->where('home.id', $home->id)
                ->where('home.name', 'base')
                ->where('home.player.id', $home->player_id)
            );
    });

    it('forbids staff without the homes edit permission', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_VIEW->value]);
        $home = MinecraftHome::factory()->for(MinecraftPlayer::factory(), 'player')->create();

        $this->actingAs($viewer)
            ->get(route(RoutesWebAdmin::MANAGE_HOMES_EDIT, $home))
            ->assertForbidden();
    });
});

describe('update', function () {
    it('updates another players home and can reassign it', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_EDIT->value]);
        $originalOwner = MinecraftPlayer::factory()->create();
        $newOwner = MinecraftPlayer::factory()->create();
        $home = MinecraftHome::factory()->for($originalOwner, 'player')->create(['name' => 'base']);
        $otherWorld = MinecraftWorld::factory()->create();

        $this->actingAs($editor)
            ->put(route(RoutesWebAdmin::MANAGE_HOMES_UPDATE, $home), adminHomePayload([
                'name' => 'moved',
                'player_uuid' => $newOwner->uuid,
                'player_alias' => $newOwner->alias,
                'world_uuid' => $otherWorld->uuid,
            ]))
            ->assertRedirectToRoute(RoutesWebAdmin::MANAGE_HOMES_INDEX->value)
            ->assertSessionHas('success', 'Home updated successfully.');

        $this->assertDatabaseHas(MinecraftHome::class, [
            'id' => $home->id,
            'player_id' => $newOwner->id,
            'name' => 'moved',
            'world_id' => $otherWorld->id,
        ]);
    });

    it('allows keeping the same name', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_EDIT->value]);
        $owner = MinecraftPlayer::factory()->create();
        $home = MinecraftHome::factory()->for($owner, 'player')->create(['name' => 'base']);

        $this->actingAs($editor)
            ->put(route(RoutesWebAdmin::MANAGE_HOMES_UPDATE, $home), adminHomePayload([
                'player_uuid' => $owner->uuid,
            ]))
            ->assertSessionHasNoErrors();

        expect($home->refresh()->world_id)->toBe($this->world->id);
    });

    it('forbids staff without the homes edit permission', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_VIEW->value]);
        $owner = MinecraftPlayer::factory()->create();
        $home = MinecraftHome::factory()->for($owner, 'player')->create(['name' => 'base']);

        $this->actingAs($viewer)
            ->put(route(RoutesWebAdmin::MANAGE_HOMES_UPDATE, $home), adminHomePayload([
                'name' => 'hijacked',
                'player_uuid' => $owner->uuid,
            ]))
            ->assertForbidden();

        expect($home->refresh()->name)->toBe('base');
    });
});

describe('destroy', function () {
    it('deletes a home', function () {
        $editor = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_EDIT->value]);
        $home = MinecraftHome::factory()->for(MinecraftPlayer::factory(), 'player')->create(['name' => 'base']);

        $this->actingAs($editor)
            ->delete(route(RoutesWebAdmin::MANAGE_HOMES_DESTROY, $home))
            ->assertRedirectToRoute(RoutesWebAdmin::MANAGE_HOMES_INDEX->value)
            ->assertSessionHas('success', 'Home base deleted successfully.');

        $this->assertModelMissing($home);
    });

    it('forbids staff without the homes edit permission', function () {
        $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::HOMES_VIEW->value]);
        $home = MinecraftHome::factory()->for(MinecraftPlayer::factory(), 'player')->create();

        $this->actingAs($viewer)
            ->delete(route(RoutesWebAdmin::MANAGE_HOMES_DESTROY, $home))
            ->assertForbidden();

        $this->assertModelExists($home);
    });
});
