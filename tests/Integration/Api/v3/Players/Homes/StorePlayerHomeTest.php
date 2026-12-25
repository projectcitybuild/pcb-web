<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\Account;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftWorld;
use App\Models\Role;

const HOME_WORLD_UUID = '7c1d8a9f-3e66-4a8b-8b64-2a3b4c5d6e7f';

function homePayload(array $overrides = []): array
{
    return [
        'name' => 'spawn',
        'world_uuid' => HOME_WORLD_UUID,
        'x' => 1,
        'y' => 2,
        'z' => 3,
        'pitch' => 4.0,
        'yaw' => 5.0,
        ...$overrides,
    ];
}

describe('validation', function () {
    it('rejects a duplicate home name for the same player with 409', function () {
        $player = MinecraftPlayer::factory()->create();
        MinecraftHome::factory()->for($player, 'player')->create(['name' => 'spawn']);

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/players/{$player->uuid}/homes", homePayload())
            ->assertConflict()
            ->assertExactJson([
                'id' => 'home_already_exists',
                'message' => 'You already have a home with this name',
            ]);

        expect(MinecraftHome::where('player_id', $player->id)->count())->toBe(1);
    });

    it('allows a home name already used by another player', function () {
        $player = MinecraftPlayer::factory()->create();
        MinecraftHome::factory()->for(MinecraftPlayer::factory(), 'player')->create(['name' => 'spawn']);

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/players/{$player->uuid}/homes", homePayload())
            ->assertCreated();

        $this->assertDatabaseHas(MinecraftHome::class, ['player_id' => $player->id, 'name' => 'spawn']);
    });

    it('requires a name and coordinates', function () {
        $player = MinecraftPlayer::factory()->create();

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/players/{$player->uuid}/homes", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name' => 'The name field is required.',
                'world_uuid' => 'The world uuid field is required.',
                'x' => 'The x field is required.',
                'yaw' => 'The yaw field is required.',
            ]);
    });

    it('rejects non-numeric coordinates', function () {
        $player = MinecraftPlayer::factory()->create();

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/players/{$player->uuid}/homes", homePayload(['x' => 'far']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['x' => 'The x must be a number.']);

        expect(MinecraftHome::count())->toBe(0);
    });
});

it('rejects creation without a server token', function () {
    $player = MinecraftPlayer::factory()->create();

    $this->postJson("http://api.localhost/v3/players/{$player->uuid}/homes", homePayload())
        ->assertUnauthorized();

    expect(MinecraftHome::count())->toBe(0);
});

it('returns 404 when the player does not exist', function () {
    $uuid = MinecraftUUID::random()->trimmed();

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$uuid}/homes", homePayload())
        ->assertNotFound();

    expect(MinecraftHome::count())->toBe(0);
});

it('creates a home for a player', function () {
    $player = MinecraftPlayer::factory()->create();
    $world = MinecraftWorld::factory()->create(['uuid' => HOME_WORLD_UUID]);

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$player->uuid}/homes", homePayload())
        ->assertCreated()
        ->assertJsonFragment([
            'name' => 'spawn',
            'player_id' => $player->id,
            'world_uuid' => HOME_WORLD_UUID,
            'world_name' => $world->name,
            'x' => 1,
            'y' => 2,
            'z' => 3,
            'pitch' => '4.0',
            'yaw' => '5.0',
        ]);

    $this->assertDatabaseHas(MinecraftHome::class, [
        'player_id' => $player->id,
        'name' => 'spawn',
        'world_id' => $world->id,
        'x' => 1,
        'y' => 2,
        'z' => 3,
        'pitch' => 4,
        'yaw' => 5,
    ]);
});

it('adds an unknown world with a placeholder name', function () {
    $player = MinecraftPlayer::factory()->create();

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$player->uuid}/homes", homePayload())
        ->assertCreated()
        ->assertJsonPath('world_name', 'Unnamed world '.HOME_WORLD_UUID);

    expect(MinecraftHome::sole()->world_id)
        ->toBe(MinecraftWorld::where('uuid', HOME_WORLD_UUID)->sole()->id);
});

it('rejects a new home once a player without bonus roles has one home', function () {
    $player = MinecraftPlayer::factory()->create();
    MinecraftHome::factory()->for($player, 'player')->create(['name' => 'first']);

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$player->uuid}/homes", homePayload(['name' => 'second']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['error' => 'You cannot create more than 1 homes']);

    expect(MinecraftHome::where('player_id', $player->id)->count())->toBe(1);
});

it('allows homes up to the limit granted by roles', function () {
    $account = Account::factory()->create();
    $account->roles()->attach(Role::factory()->create(['name' => 'trusted', 'additional_homes' => 2]));
    $player = MinecraftPlayer::factory()->create(['account_id' => $account->id]);
    MinecraftHome::factory()->for($player, 'player')->create(['name' => 'first']);

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$player->uuid}/homes", homePayload(['name' => 'second']))
        ->assertCreated();

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$player->uuid}/homes", homePayload(['name' => 'third']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['error' => 'You cannot create more than 2 homes']);

    expect(MinecraftHome::where('player_id', $player->id)->pluck('name')->sort()->values()->all())
        ->toBe(['first', 'second']);
});
