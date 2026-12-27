<?php

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerWorldTime;
use App\Models\MinecraftWorld;
use App\Models\ServerToken;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

const WORLD_TIME_WORLD_UUID = '7b1f3c9e-2a4d-4e8f-9c0b-1d2e3f4a5b6c';

/**
 * @param  list<array<string, mixed>>  $increments
 * @return array{event_id: string, event_type: string, payload: array{increments: list<array<string, mixed>>}}
 */
function minecraftWorldTimeEnvelope(array $increments, string $eventId = 'c2d4e6f8-1a3b-4c5d-8e7f-9a0b1c2d3e4f'): array
{
    return [
        'event_id' => $eventId,
        'event_type' => 'minecraft.player_world_time',
        'payload' => ['increments' => $increments],
    ];
}

/**
 * @return array{player_uuid: string, world_uuid: string, game_mode: string, duration_seconds: int|string}
 */
function minecraftWorldTimeIncrement(MinecraftPlayer $player, string $gameMode = 'survival', int|string $durationSeconds = 5): array
{
    return [
        'player_uuid' => $player->uuid,
        'world_uuid' => WORLD_TIME_WORLD_UUID,
        'game_mode' => $gameMode,
        'duration_seconds' => $durationSeconds,
    ];
}

function worldTimeWorld(): MinecraftWorld
{
    return MinecraftWorld::factory()->create(['uuid' => WORLD_TIME_WORLD_UUID]);
}

function survivalTimeFor(MinecraftPlayer $player): ?int
{
    return MinecraftPlayerWorldTime::query()
        ->where('player_id', $player->id)
        ->whereRelation('world', 'uuid', WORLD_TIME_WORLD_UUID)
        ->value('survival_time');
}

describe('authentication and validation', function () {
    it('returns 401 without a server token', function () {
        $player = MinecraftPlayer::factory()->create();

        $this->postJson('http://api.localhost/v3/server/ingest/world-times', minecraftWorldTimeEnvelope([
            minecraftWorldTimeIncrement($player),
        ]))->assertUnauthorized();

        $this->assertDatabaseCount(MinecraftPlayerWorldTime::class, 0);
    });

    it('returns 422 when the event envelope is missing', function () {
        $player = MinecraftPlayer::factory()->create();

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/world-times', [
                'increments' => [minecraftWorldTimeIncrement($player)],
            ])
            ->assertInvalid(['event_id', 'event_type', 'payload']);

        $this->assertDatabaseCount(MinecraftPlayerWorldTime::class, 0);
    });

    it('returns 422 for an invalid increment', function (array $overrides, string $invalidField) {
        $player = MinecraftPlayer::factory()->create();

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/world-times', minecraftWorldTimeEnvelope([
                [...minecraftWorldTimeIncrement($player), ...$overrides],
            ]))
            ->assertInvalid([$invalidField]);

        $this->assertDatabaseCount(MinecraftPlayerWorldTime::class, 0);
        $this->assertDatabaseCount('event_receipts', 0);
    })->with([
        'unknown game mode' => [['game_mode' => 'hardcore'], 'increments.0.game_mode'],
        'zero duration' => [['duration_seconds' => 0], 'increments.0.duration_seconds'],
        'duration over 30 days' => [['duration_seconds' => 2_592_001], 'increments.0.duration_seconds'],
        'invalid world UUID' => [['world_uuid' => 'invalid'], 'increments.0.world_uuid'],
        'unexpected field' => [['server_id' => 1], 'increments.0'],
    ]);

    it('accepts a duration of exactly 30 days', function () {
        $player = MinecraftPlayer::factory()->create();

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/world-times', minecraftWorldTimeEnvelope([
                minecraftWorldTimeIncrement($player, durationSeconds: 2_592_000),
            ]))
            ->assertNoContent();

        expect(survivalTimeFor($player))->toBe(2_592_000);
    });

    it('returns 422 for a batch with a malformed increment without applying the valid ones', function () {
        $player = MinecraftPlayer::factory()->create();

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/world-times', minecraftWorldTimeEnvelope([
                minecraftWorldTimeIncrement($player, durationSeconds: 10),
                [...minecraftWorldTimeIncrement($player, 'creative', 20), 'world_uuid' => 'invalid'],
            ]))
            ->assertInvalid(['increments.1.world_uuid']);

        $this->assertDatabaseCount(MinecraftPlayerWorldTime::class, 0);
    });

    it('returns 422 for an unknown player and rolls back the receipt so the event can be retried', function () {
        $knownPlayer = MinecraftPlayer::factory()->create();
        $unknownPlayer = MinecraftPlayer::factory()->make(['uuid' => '069a79f444e94726a5befca90e38aaf5']);
        $serverToken = ServerToken::factory()->create();
        $envelope = minecraftWorldTimeEnvelope([
            minecraftWorldTimeIncrement($knownPlayer),
            minecraftWorldTimeIncrement($unknownPlayer),
        ]);

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/world-times', $envelope)
            ->assertInvalid(['increments' => 'One or more player UUIDs do not exist.']);

        $this->assertDatabaseCount(MinecraftPlayerWorldTime::class, 0);
        $this->assertDatabaseCount('event_receipts', 0);

        $unknownPlayer->save();
        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/world-times', $envelope)
            ->assertNoContent();

        expect(survivalTimeFor($knownPlayer))->toBe(5);
        expect(survivalTimeFor($unknownPlayer))->toBe(5);
    });
});

describe('recording', function () {
    it('adds each game mode to its own counter without replacing existing totals', function () {
        $player = MinecraftPlayer::factory()->create();
        $worldTime = MinecraftPlayerWorldTime::factory()->create([
            'player_id' => $player->id,
            'world_id' => worldTimeWorld()->id,
            'survival_time' => 80,
            'creative_time' => 30,
            'adventure_time' => 40,
            'spectator_time' => 50,
        ]);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/world-times', minecraftWorldTimeEnvelope([
                minecraftWorldTimeIncrement($player, 'survival', 5),
                minecraftWorldTimeIncrement($player, 'creative', 6),
                minecraftWorldTimeIncrement($player, 'adventure', 7),
                minecraftWorldTimeIncrement($player, 'spectator', 8),
            ]))
            ->assertNoContent();

        expect($worldTime->refresh()->only(['survival_time', 'creative_time', 'adventure_time', 'spectator_time']))
            ->toBe(['survival_time' => 85, 'creative_time' => 36, 'adventure_time' => 47, 'spectator_time' => 58]);
    });

    it('creates a zeroed aggregate for a new player and world before adding the increment', function () {
        $player = MinecraftPlayer::factory()->create();

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/world-times', minecraftWorldTimeEnvelope([
                minecraftWorldTimeIncrement($player, 'creative', 9),
            ]))
            ->assertNoContent();

        $world = MinecraftWorld::query()->sole();
        expect($world->only(['uuid', 'name']))->toBe(['uuid' => WORLD_TIME_WORLD_UUID, 'name' => 'Unnamed world '.WORLD_TIME_WORLD_UUID])
            ->and(MinecraftPlayerWorldTime::query()->sole()->only([
                'player_id', 'world_id', 'survival_time', 'creative_time', 'adventure_time', 'spectator_time',
            ]))->toBe([
                'player_id' => $player->id,
                'world_id' => $world->id,
                'survival_time' => 0,
                'creative_time' => 9,
                'adventure_time' => 0,
                'spectator_time' => 0,
            ]);
    });

    it('treats dashed player UUIDs and upper-case world UUIDs as the same aggregate', function () {
        $player = MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/world-times', minecraftWorldTimeEnvelope([
                minecraftWorldTimeIncrement($player, durationSeconds: 5),
                [
                    'player_uuid' => '069a79f4-44e9-4726-a5be-fca90e38aaf5',
                    'world_uuid' => strtoupper(WORLD_TIME_WORLD_UUID),
                    'game_mode' => 'survival',
                    'duration_seconds' => 7,
                ],
            ]))
            ->assertNoContent();

        $this->assertDatabaseCount(MinecraftPlayerWorldTime::class, 1);
        expect(survivalTimeFor($player))->toBe(12);
    });

    it('applies repeated player-world increments with one lookup and one update', function () {
        $player = MinecraftPlayer::factory()->create();
        $worldTime = MinecraftPlayerWorldTime::factory()->create([
            'player_id' => $player->id,
            'world_id' => worldTimeWorld()->id,
            'survival_time' => 0,
            'creative_time' => 0,
        ]);
        $worldTimeQueries = [];
        DB::listen(function (QueryExecuted $query) use (&$worldTimeQueries): void {
            if (str_contains(strtolower($query->sql), 'minecraft_player_world_times')) {
                $worldTimeQueries[] = strtolower(ltrim($query->sql));
            }
        });

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/world-times', minecraftWorldTimeEnvelope([
                minecraftWorldTimeIncrement($player, 'survival', 5),
                minecraftWorldTimeIncrement($player, 'creative', 6),
                minecraftWorldTimeIncrement($player, 'survival', 7),
                minecraftWorldTimeIncrement($player, 'creative', 2),
            ]))
            ->assertNoContent();

        expect(collect($worldTimeQueries)->filter(fn (string $sql): bool => str_starts_with($sql, 'select')))->toHaveCount(1);
        expect(collect($worldTimeQueries)->filter(fn (string $sql): bool => str_starts_with($sql, 'update')))->toHaveCount(1);
        expect($worldTime->refresh()->only(['survival_time', 'creative_time']))
            ->toBe(['survival_time' => 12, 'creative_time' => 8]);
    });

    it('locks the player rows while applying increments', function () {
        $player = MinecraftPlayer::factory()->create();
        $playerQueries = [];
        DB::listen(function (QueryExecuted $query) use (&$playerQueries): void {
            $sql = strtolower($query->sql);

            if (str_starts_with($sql, 'select') && str_contains($sql, ' from `minecraft_players`')) {
                $playerQueries[] = $sql;
            }
        });

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/world-times', minecraftWorldTimeEnvelope([
                minecraftWorldTimeIncrement($player),
            ]))
            ->assertNoContent();

        expect($playerQueries)->toHaveCount(1);
        expect($playerQueries[0])->toContain('for update');
    });
});

describe('idempotency', function () {
    it('replays a retried event with a replay header without adding the time again', function () {
        $player = MinecraftPlayer::factory()->create();
        $serverToken = ServerToken::factory()->create();
        $envelope = minecraftWorldTimeEnvelope([minecraftWorldTimeIncrement($player)]);
        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/world-times', $envelope)
            ->assertNoContent()
            ->assertHeaderMissing('X-Server-Event-Replayed');

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/world-times', $envelope)
            ->assertNoContent()
            ->assertHeader('X-Server-Event-Replayed', 'true');

        expect(survivalTimeFor($player))->toBe(5);
        $this->assertDatabaseCount('event_receipts', 1);
    });

    it('replays a retried event after the referenced player UUID changes', function () {
        $player = MinecraftPlayer::factory()->create();
        $serverToken = ServerToken::factory()->create();
        $envelope = minecraftWorldTimeEnvelope([minecraftWorldTimeIncrement($player)]);
        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/world-times', $envelope)
            ->assertNoContent();
        $player->update(['uuid' => '069a79f444e94726a5befca90e38aaf5']);

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/world-times', $envelope)
            ->assertNoContent()
            ->assertHeader('X-Server-Event-Replayed', 'true');

        expect(survivalTimeFor($player))->toBe(5);
    });

    it('returns 409 for a retried event ID with a different payload without adding time', function () {
        $player = MinecraftPlayer::factory()->create();
        $serverToken = ServerToken::factory()->create();
        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/world-times', minecraftWorldTimeEnvelope([
                minecraftWorldTimeIncrement($player, durationSeconds: 5),
            ]))
            ->assertNoContent();

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/world-times', minecraftWorldTimeEnvelope([
                minecraftWorldTimeIncrement($player, durationSeconds: 6),
            ]))
            ->assertConflict();

        expect(survivalTimeFor($player))->toBe(5);
    });

    it('returns 503 without adding time while the original result is not stored', function () {
        $player = MinecraftPlayer::factory()->create();
        $serverToken = ServerToken::factory()->create();
        $envelope = minecraftWorldTimeEnvelope([minecraftWorldTimeIncrement($player)]);
        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/world-times', $envelope)
            ->assertNoContent();
        DB::table('event_receipts')->update(['response_body' => null, 'response_status' => null]);

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/world-times', $envelope)
            ->assertServiceUnavailable();

        expect(survivalTimeFor($player))->toBe(5);
    });

    it('applies the same event ID from two different servers independently', function () {
        $player = MinecraftPlayer::factory()->create();
        $envelope = minecraftWorldTimeEnvelope([minecraftWorldTimeIncrement($player)]);

        $this->withServerToken(ServerToken::factory()->create())
            ->postJson('http://api.localhost/v3/server/ingest/world-times', $envelope)
            ->assertNoContent();
        $this->withServerToken(ServerToken::factory()->create())
            ->postJson('http://api.localhost/v3/server/ingest/world-times', $envelope)
            ->assertNoContent()
            ->assertHeaderMissing('X-Server-Event-Replayed');

        expect(survivalTimeFor($player))->toBe(10);
        $this->assertDatabaseCount('event_receipts', 2);
    });
});
