<?php

use App\Models\MinecraftWarp;
use App\Models\MinecraftWorld;

const WARP_WORLD_UUID = '5b0c6f7e-2f55-4f7a-9a53-1f2a3b4c5d6e';

function warpPayload(array $overrides = []): array
{
    return [
        'name' => 'spawn',
        'world_uuid' => WARP_WORLD_UUID,
        'x' => 1,
        'y' => 64,
        'z' => 2,
        'pitch' => 0,
        'yaw' => 90,
        ...$overrides,
    ];
}

describe('index', function () {
    it('lists warps alphabetically', function () {
        $zoo = MinecraftWarp::factory()->create(['name' => 'zoo']);
        $arena = MinecraftWarp::factory()->create(['name' => 'arena']);

        $this->withServerToken()
            ->getJson('http://api.localhost/v3/warps')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.id', $arena->id)
            ->assertJsonPath('data.1.id', $zoo->id);
    });

    it('paginates with the requested page size', function () {
        MinecraftWarp::factory()->count(3)->create();

        $this->withServerToken()
            ->getJson('http://api.localhost/v3/warps?page_size=2')
            ->assertOk()
            ->assertJsonPath('per_page', 2)
            ->assertJsonPath('last_page', 2)
            ->assertJsonCount(2, 'data');
    });
});

describe('bulk', function () {
    it('returns every warp alphabetically without pagination', function () {
        $zoo = MinecraftWarp::factory()->create(['name' => 'zoo']);
        $arena = MinecraftWarp::factory()->create(['name' => 'arena']);

        $this->withServerToken()
            ->getJson('http://api.localhost/v3/warps/all')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $arena->id)
            ->assertJsonPath('0.name', 'arena')
            ->assertJsonPath('1.id', $zoo->id);
    });
});

describe('names', function () {
    it('lists only the id and name of every warp', function () {
        $arena = MinecraftWarp::factory()->create(['name' => 'arena']);

        $this->withServerToken()
            ->getJson('http://api.localhost/v3/warps/names')
            ->assertOk()
            ->assertExactJson([
                ['id' => $arena->id, 'name' => 'arena'],
            ]);
    });
});

describe('show', function () {
    it('shows a warp', function () {
        $world = MinecraftWorld::factory()->create(['name' => 'survival']);
        $warp = MinecraftWarp::factory()->for($world, 'world')->create([
            'name' => 'arena',
            'x' => 5,
            'y' => 70,
            'z' => -3,
            'pitch' => 12.5,
            'yaw' => 180,
        ]);

        $this->withServerToken()
            ->getJson("http://api.localhost/v3/warps/{$warp->id}")
            ->assertOk()
            ->assertJsonPath('id', $warp->id)
            ->assertJsonPath('name', 'arena')
            ->assertJsonPath('world_uuid', $world->uuid)
            ->assertJsonPath('world_name', 'survival')
            ->assertJsonPath('x', 5)
            ->assertJsonPath('y', 70)
            ->assertJsonPath('z', -3)
            ->assertJsonPath('pitch', '12.5')
            ->assertJsonPath('yaw', '180.0');
    });

    it('returns 404 for an unknown warp', function () {
        $this->withServerToken()
            ->getJson('http://api.localhost/v3/warps/999999')
            ->assertNotFound();
    });
});

describe('store', function () {
    it('rejects warp creation without a server token', function () {
        $this->postJson('http://api.localhost/v3/warps', warpPayload())
            ->assertUnauthorized();

        expect(MinecraftWarp::count())->toBe(0);
    });

    it('creates a warp', function () {
        $world = MinecraftWorld::factory()->create(['uuid' => WARP_WORLD_UUID]);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/warps', warpPayload())
            ->assertCreated()
            ->assertJsonPath('name', 'spawn')
            ->assertJsonPath('world_uuid', WARP_WORLD_UUID)
            ->assertJsonPath('world_name', $world->name);

        $this->assertDatabaseHas(MinecraftWarp::class, [
            'name' => 'spawn',
            'world_id' => $world->id,
            'x' => 1,
            'y' => 64,
            'z' => 2,
            'pitch' => 0,
            'yaw' => 90,
        ]);
    });

    it('adds an unknown world with a placeholder name', function () {
        $this->withServerToken()
            ->postJson('http://api.localhost/v3/warps', warpPayload(['world_uuid' => strtoupper(WARP_WORLD_UUID)]))
            ->assertCreated()
            ->assertJsonPath('world_name', 'Unnamed world '.WARP_WORLD_UUID);

        expect(MinecraftWarp::sole()->world_id)
            ->toBe(MinecraftWorld::where('uuid', WARP_WORLD_UUID)->sole()->id);
    });

    it('requires a name and coordinates', function () {
        $this->withServerToken()
            ->postJson('http://api.localhost/v3/warps', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name' => 'The name field is required.',
                'world_uuid' => 'The world uuid field is required.',
                'x' => 'The x field is required.',
                'pitch' => 'The pitch field is required.',
            ]);
    });

    it('rejects a name with spaces', function () {
        $this->withServerToken()
            ->postJson('http://api.localhost/v3/warps', warpPayload(['name' => 'my warp']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'The name may only contain letters, numbers, dashes and underscores.']);

        expect(MinecraftWarp::count())->toBe(0);
    });

    it('rejects a duplicate name', function () {
        MinecraftWarp::factory()->create(['name' => 'spawn']);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/warps', warpPayload(['name' => 'spawn']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'The name has already been taken.']);

        expect(MinecraftWarp::count())->toBe(1);
    });

    it('ignores non-validated attributes when creating a warp', function () {
        $this->travelTo('2026-06-01 12:00:00');

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/warps', warpPayload([
                'name' => 'mass-assign-warp',
                'created_at' => '2000-01-01 00:00:00',
            ]))
            ->assertCreated();

        expect(MinecraftWarp::where('name', 'mass-assign-warp')->sole()->created_at->toDateTimeString())
            ->toBe('2026-06-01 12:00:00');
    });
});

describe('update', function () {
    it('updates a warp', function () {
        $warp = MinecraftWarp::factory()->create(['name' => 'spawn']);
        $world = MinecraftWorld::factory()->create();

        $this->withServerToken()
            ->putJson("http://api.localhost/v3/warps/{$warp->id}", warpPayload([
                'name' => 'new-spawn',
                'world_uuid' => $world->uuid,
                'x' => 100,
            ]))
            ->assertOk()
            ->assertJsonPath('name', 'new-spawn')
            ->assertJsonPath('x', 100);

        $this->assertDatabaseHas(MinecraftWarp::class, [
            'id' => $warp->id,
            'name' => 'new-spawn',
            'world_id' => $world->id,
            'x' => 100,
        ]);
    });

    it('allows keeping the same name', function () {
        $warp = MinecraftWarp::factory()->create(['name' => 'spawn']);

        $this->withServerToken()
            ->putJson("http://api.localhost/v3/warps/{$warp->id}", warpPayload(['name' => 'spawn']))
            ->assertOk();
    });

    it('rejects a name used by another warp', function () {
        $warp = MinecraftWarp::factory()->create(['name' => 'spawn']);
        MinecraftWarp::factory()->create(['name' => 'arena']);

        $this->withServerToken()
            ->putJson("http://api.localhost/v3/warps/{$warp->id}", warpPayload(['name' => 'arena']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'The name has already been taken.']);

        expect($warp->refresh()->name)->toBe('spawn');
    });

    it('rejects updates without a server token', function () {
        $warp = MinecraftWarp::factory()->create(['name' => 'spawn']);

        $this->putJson("http://api.localhost/v3/warps/{$warp->id}", warpPayload(['name' => 'hijacked']))
            ->assertUnauthorized();

        expect($warp->refresh()->name)->toBe('spawn');
    });

    it('ignores non-validated attributes when updating a warp', function () {
        $this->travelTo('2026-06-01 12:00:00');
        $warp = MinecraftWarp::factory()->create(['name' => 'spawn', 'created_at' => now()]);

        $this->withServerToken()
            ->putJson("http://api.localhost/v3/warps/{$warp->id}", warpPayload([
                'created_at' => '2000-01-01 00:00:00',
            ]))
            ->assertOk();

        expect($warp->refresh()->created_at->toDateTimeString())->toBe('2026-06-01 12:00:00');
    });
});

describe('destroy', function () {
    it('deletes a warp', function () {
        $warp = MinecraftWarp::factory()->create();
        $otherWarp = MinecraftWarp::factory()->create();

        $this->withServerToken()
            ->deleteJson("http://api.localhost/v3/warps/{$warp->id}")
            ->assertOk()
            ->assertExactJson([]);

        $this->assertModelMissing($warp);
        $this->assertModelExists($otherWarp);
    });

    it('rejects deletion without a server token', function () {
        $warp = MinecraftWarp::factory()->create();

        $this->deleteJson("http://api.localhost/v3/warps/{$warp->id}")
            ->assertUnauthorized();

        $this->assertModelExists($warp);
    });
});
