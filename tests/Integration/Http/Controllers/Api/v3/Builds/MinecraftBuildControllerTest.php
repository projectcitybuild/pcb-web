<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\Account;
use App\Models\MinecraftBuild;
use App\Models\MinecraftBuildVote;
use App\Models\MinecraftPlayer;
use App\Models\Role;

function buildCoordinates(array $overrides = []): array
{
    return [
        'world' => 'creative',
        'x' => 10,
        'y' => 64,
        'z' => -20,
        'pitch' => 1.5,
        'yaw' => 90.0,
        ...$overrides,
    ];
}

describe('index', function () {
    it('lists builds ordered by votes descending', function () {
        $owner = MinecraftPlayer::factory()->create();
        $leastVoted = MinecraftBuild::factory()->for($owner, 'player')->create(['votes' => 1]);
        $mostVoted = MinecraftBuild::factory()->for($owner, 'player')->create(['votes' => 9]);
        $middle = MinecraftBuild::factory()->for($owner, 'player')->create(['votes' => 4]);

        $this->withServerToken()
            ->getJson('http://api.localhost/v3/builds')
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonPath('data.0.id', $mostVoted->id)
            ->assertJsonPath('data.1.id', $middle->id)
            ->assertJsonPath('data.2.id', $leastVoted->id);
    });

    it('caps the page size at 25', function () {
        $owner = MinecraftPlayer::factory()->create();
        MinecraftBuild::factory()->for($owner, 'player')->count(27)->create();

        $this->withServerToken()
            ->getJson('http://api.localhost/v3/builds?page_size=100')
            ->assertOk()
            ->assertJsonPath('per_page', 25)
            ->assertJsonCount(25, 'data');
    });

    it('rejects a non-positive page size', function () {
        $this->withServerToken()
            ->getJson('http://api.localhost/v3/builds?page_size=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['page_size' => 'The page size must be greater than 0.']);
    });
});

describe('show', function () {
    it('shows a build with its owner', function () {
        $owner = MinecraftPlayer::factory()->create(['alias' => 'BuildOwner']);
        $build = MinecraftBuild::factory()->for($owner, 'player')->create([
            'name' => 'castle',
            'description' => 'A big castle',
            'votes' => 3,
        ]);

        $this->withServerToken()
            ->getJson("http://api.localhost/v3/builds/{$build->id}")
            ->assertOk()
            ->assertJsonPath('id', $build->id)
            ->assertJsonPath('name', 'castle')
            ->assertJsonPath('description', 'A big castle')
            ->assertJsonPath('votes', 3)
            ->assertJsonPath('player.id', $owner->id)
            ->assertJsonPath('player.alias', 'BuildOwner');
    });

    it('returns 404 for an unknown build', function () {
        $this->withServerToken()
            ->getJson('http://api.localhost/v3/builds/999999')
            ->assertNotFound();
    });
});

describe('store', function () {
    it('rejects creation without a server token', function () {
        $this->postJson('http://api.localhost/v3/builds', [
            'player_uuid' => MinecraftUUID::random()->full(),
            'alias' => 'Builder',
            'name' => 'unauthenticated',
            ...buildCoordinates(),
        ])->assertUnauthorized();

        expect(MinecraftBuild::count())->toBe(0);
    });

    it('requires all fields', function () {
        $this->withServerToken()
            ->postJson('http://api.localhost/v3/builds', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'player_uuid' => 'The player uuid field is required.',
                'alias' => 'The alias field is required.',
                'name' => 'The name field is required.',
                'world' => 'The world field is required.',
                'x' => 'The x field is required.',
                'yaw' => 'The yaw field is required.',
            ]);
    });

    it('rejects an invalid player uuid', function () {
        $this->withServerToken()
            ->postJson('http://api.localhost/v3/builds', [
                'player_uuid' => 'not-a-uuid',
                'alias' => 'Builder',
                'name' => 'castle',
                ...buildCoordinates(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['player_uuid' => 'not-a-uuid is not a valid Minecraft UUID']);
    });

    it('rejects a duplicate build name', function () {
        $owner = MinecraftPlayer::factory()->create();
        MinecraftBuild::factory()->for($owner, 'player')->create(['name' => 'castle']);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/builds', [
                'player_uuid' => MinecraftUUID::random()->full(),
                'alias' => 'Builder',
                'name' => 'castle',
                ...buildCoordinates(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'The name has already been taken.']);

        expect(MinecraftBuild::count())->toBe(1);
    });

    it('persists a build for an existing player and refreshes their alias', function () {
        $owner = MinecraftPlayer::factory()->create(['alias' => 'OldAlias']);

        $this->withServerToken()->postJson('http://api.localhost/v3/builds', [
            'player_uuid' => $owner->uuid,
            'alias' => 'NewAlias',
            'name' => 'castle',
            ...buildCoordinates(),
        ]);

        $this->assertDatabaseHas(MinecraftBuild::class, [
            'player_id' => $owner->id,
            'name' => 'castle',
            'votes' => 0,
            'world' => 'creative',
            'x' => 10,
            'y' => 64,
            'z' => -20,
        ]);
        expect($owner->refresh()->alias)->toBe('NewAlias');
    });

    it('persists a build and creates the player when the uuid is unknown', function () {
        $uuid = MinecraftUUID::random();

        $this->withServerToken()->postJson('http://api.localhost/v3/builds', [
            'player_uuid' => $uuid->full(),
            'alias' => 'FreshBuilder',
            'name' => 'castle',
            ...buildCoordinates(),
        ]);

        $player = MinecraftPlayer::whereUuid($uuid)->sole();
        expect($player->alias)->toBe('FreshBuilder');
        $this->assertDatabaseHas(MinecraftBuild::class, ['player_id' => $player->id, 'name' => 'castle']);
    });

    it('returns the created build', function () {
        $owner = MinecraftPlayer::factory()->create();

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/builds', [
                'player_uuid' => $owner->uuid,
                'alias' => 'Builder',
                'name' => 'castle',
                ...buildCoordinates(),
            ])
            ->assertCreated()
            ->assertJsonPath('name', 'castle')
            ->assertJsonPath('player_id', $owner->id)
            ->assertJsonPath('votes', 0);
    });
});

describe('update', function () {
    it('rejects updates without a server token', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create(['name' => 'castle']);

        $this->putJson("http://api.localhost/v3/builds/{$build->id}", [
            'player_uuid' => $owner->uuid,
            'name' => 'renamed',
            ...buildCoordinates(),
        ])->assertUnauthorized();

        expect($build->refresh()->name)->toBe('castle');
    });

    it('lets the owner update their build', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create(['name' => 'castle']);

        $this->withServerToken()
            ->putJson("http://api.localhost/v3/builds/{$build->id}", [
                'player_uuid' => $owner->uuid,
                'name' => 'fortress',
                ...buildCoordinates(['world' => 'survival', 'x' => 1, 'y' => 2, 'z' => 3]),
            ])
            ->assertOk()
            ->assertJsonPath('name', 'fortress')
            ->assertJsonPath('world', 'survival');

        $this->assertDatabaseHas(MinecraftBuild::class, [
            'id' => $build->id,
            'player_id' => $owner->id,
            'name' => 'fortress',
            'world' => 'survival',
            'x' => 1,
            'y' => 2,
            'z' => 3,
        ]);
    });

    it('allows keeping the same name', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create(['name' => 'castle']);

        $this->withServerToken()
            ->putJson("http://api.localhost/v3/builds/{$build->id}", [
                'player_uuid' => $owner->uuid,
                'name' => 'castle',
                ...buildCoordinates(),
            ])
            ->assertOk();
    });

    it('rejects clearing the build name', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create(['name' => 'castle']);

        $this->withServerToken()
            ->patchJson("http://api.localhost/v3/builds/{$build->id}/set", [
                'player_uuid' => $owner->uuid,
                'name' => '',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'The name field is required.']);

        expect($build->refresh()->name)->toBe('castle');
    });

    it('rejects a name used by another build', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create(['name' => 'castle']);
        MinecraftBuild::factory()->for($owner, 'player')->create(['name' => 'fortress']);

        $this->withServerToken()
            ->putJson("http://api.localhost/v3/builds/{$build->id}", [
                'player_uuid' => $owner->uuid,
                'name' => 'fortress',
                ...buildCoordinates(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'The name has already been taken.']);

        expect($build->refresh()->name)->toBe('castle');
    });

    it('lets a staff player update another players build', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create(['name' => 'castle']);
        $staffAccount = Account::factory()->create();
        $staffAccount->roles()->attach(Role::factory()->staff()->create());
        $staffPlayer = MinecraftPlayer::factory()->create(['account_id' => $staffAccount->id]);

        $this->withServerToken()
            ->putJson("http://api.localhost/v3/builds/{$build->id}", [
                'player_uuid' => $staffPlayer->uuid,
                'name' => 'moderated',
                ...buildCoordinates(),
            ])
            ->assertOk();

        $this->assertDatabaseHas(MinecraftBuild::class, [
            'id' => $build->id,
            'player_id' => $owner->id,
            'name' => 'moderated',
        ]);
    });

    it('forbids a non-owner non-staff player from updating a build', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create(['name' => 'castle']);
        $account = Account::factory()->create();
        $account->roles()->attach(Role::factory()->create(['role_type' => 'player']));
        $otherPlayer = MinecraftPlayer::factory()->create(['account_id' => $account->id]);

        $this->withServerToken()
            ->putJson("http://api.localhost/v3/builds/{$build->id}", [
                'player_uuid' => $otherPlayer->uuid,
                'name' => 'hijacked',
                ...buildCoordinates(),
            ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Only the build owner can edit this build');

        expect($build->refresh()->name)->toBe('castle');
    });

    it('rejects an unknown player uuid with 400', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create(['name' => 'castle']);

        $this->withServerToken()
            ->putJson("http://api.localhost/v3/builds/{$build->id}", [
                'player_uuid' => MinecraftUUID::random()->full(),
                'name' => 'hijacked',
                ...buildCoordinates(),
            ])
            ->assertBadRequest()
            ->assertJsonPath('message', 'Player not found');

        expect($build->refresh()->name)->toBe('castle');
    });
});

describe('patch', function () {
    it('sets the description and lore for the owner', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create(['name' => 'castle']);

        $this->withServerToken()
            ->patchJson("http://api.localhost/v3/builds/{$build->id}/set", [
                'player_uuid' => $owner->uuid,
                'description' => 'Tall walls',
                'lore' => 'Built in the first age',
            ])
            ->assertOk()
            ->assertJsonPath('description', 'Tall walls')
            ->assertJsonPath('lore', 'Built in the first age')
            ->assertJsonPath('name', 'castle');

        $this->assertDatabaseHas(MinecraftBuild::class, [
            'id' => $build->id,
            'name' => 'castle',
            'description' => 'Tall walls',
            'lore' => 'Built in the first age',
        ]);
    });

    it('renames the build', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create(['name' => 'castle']);

        $this->withServerToken()
            ->patchJson("http://api.localhost/v3/builds/{$build->id}/set", [
                'player_uuid' => $owner->uuid,
                'name' => 'fortress',
            ])
            ->assertOk();

        expect($build->refresh()->name)->toBe('fortress');
    });

    it('clears the description and lore when given empty values', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create([
            'description' => 'Old description',
            'lore' => 'Old lore',
        ]);

        $this->withServerToken()
            ->patchJson("http://api.localhost/v3/builds/{$build->id}/set", [
                'player_uuid' => $owner->uuid,
                'description' => '',
                'lore' => '',
            ])
            ->assertOk()
            ->assertJsonPath('description', null)
            ->assertJsonPath('lore', null);

        $this->assertDatabaseHas(MinecraftBuild::class, [
            'id' => $build->id,
            'description' => null,
            'lore' => null,
        ]);
    });

    it('leaves fields that are not sent unchanged', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create([
            'name' => 'castle',
            'description' => 'Keep me',
            'lore' => 'Keep me too',
        ]);

        $this->withServerToken()
            ->patchJson("http://api.localhost/v3/builds/{$build->id}/set", [
                'player_uuid' => $owner->uuid,
            ])
            ->assertOk();

        $this->assertDatabaseHas(MinecraftBuild::class, [
            'id' => $build->id,
            'name' => 'castle',
            'description' => 'Keep me',
            'lore' => 'Keep me too',
        ]);
    });

    it('rejects a name used by another build', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create(['name' => 'castle']);
        MinecraftBuild::factory()->for($owner, 'player')->create(['name' => 'fortress']);

        $this->withServerToken()
            ->patchJson("http://api.localhost/v3/builds/{$build->id}/set", [
                'player_uuid' => $owner->uuid,
                'name' => 'fortress',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'The name has already been taken.']);
    });

    it('forbids a non-owner from patching a build', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create(['description' => 'Original']);
        $otherPlayer = MinecraftPlayer::factory()->create();

        $this->withServerToken()
            ->patchJson("http://api.localhost/v3/builds/{$build->id}/set", [
                'player_uuid' => $otherPlayer->uuid,
                'description' => 'Vandalised',
            ])
            ->assertForbidden();

        expect($build->refresh()->description)->toBe('Original');
    });

    it('rejects patching without a server token', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create(['description' => 'Original']);

        $this->patchJson("http://api.localhost/v3/builds/{$build->id}/set", [
            'player_uuid' => $owner->uuid,
            'description' => 'Changed',
        ])->assertUnauthorized();

        expect($build->refresh()->description)->toBe('Original');
    });
});

describe('destroy', function () {
    it('deletes the build and its votes for the owner', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create(['votes' => 1]);
        $otherBuild = MinecraftBuild::factory()->for($owner, 'player')->create(['votes' => 1]);
        $voter = MinecraftPlayer::factory()->create();
        $vote = MinecraftBuildVote::create(['player_id' => $voter->id, 'build_id' => $build->id]);
        $otherVote = MinecraftBuildVote::create(['player_id' => $voter->id, 'build_id' => $otherBuild->id]);

        $this->withServerToken()
            ->deleteJson("http://api.localhost/v3/builds/{$build->id}", [
                'player_uuid' => $owner->uuid,
            ])
            ->assertOk()
            ->assertExactJson([]);

        $this->assertModelMissing($build);
        $this->assertModelMissing($vote);
        $this->assertModelExists($otherBuild);
        $this->assertModelExists($otherVote);
    });

    it('forbids a non-owner from deleting a build', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create();
        $otherPlayer = MinecraftPlayer::factory()->create();

        $this->withServerToken()
            ->deleteJson("http://api.localhost/v3/builds/{$build->id}", [
                'player_uuid' => $otherPlayer->uuid,
            ])
            ->assertForbidden();

        $this->assertModelExists($build);
    });

    it('requires the player uuid', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create();

        $this->withServerToken()
            ->deleteJson("http://api.localhost/v3/builds/{$build->id}", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['player_uuid' => 'The player uuid field is required.']);

        $this->assertModelExists($build);
    });

    it('rejects deletion without a server token', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create();

        $this->deleteJson("http://api.localhost/v3/builds/{$build->id}", [
            'player_uuid' => $owner->uuid,
        ])->assertUnauthorized();

        $this->assertModelExists($build);
    });
});
