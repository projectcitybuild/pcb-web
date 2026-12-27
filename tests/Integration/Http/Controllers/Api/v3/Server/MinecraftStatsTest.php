<?php

use App\Domains\MinecraftServerEvents\Services\ServerEventIdempotency;
use App\Domains\MinecraftStats\Data\PlayerStatIncrement;
use App\Domains\MinecraftStats\Jobs\IncrementPlayerStatsBatchJob;
use App\Models\MinecraftPlayer;
use App\Models\ServerToken;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

/**
 * @param  array<string, array<string, mixed>>  $players
 * @return array{event_id: string, event_type: string, payload: array{players: array<string, array<string, mixed>>}}
 */
function minecraftStatsEnvelope(array $players, string $eventId = '5d6e7f80-91a2-4b3c-8d4e-5f6a7b8c9d0e'): array
{
    return [
        'event_id' => $eventId,
        'event_type' => 'minecraft.player_stats',
        'payload' => ['players' => $players],
    ];
}

function handleStatsJob(IncrementPlayerStatsBatchJob $job): void
{
    $job->handle(app(ServerEventIdempotency::class));
}

describe('authentication and validation', function () {
    it('returns 401 without a server token and dispatches nothing', function () {
        Queue::fake([IncrementPlayerStatsBatchJob::class]);

        $this->postJson('http://api.localhost/v3/server/ingest/player-stats', minecraftStatsEnvelope([
            '069a79f444e94726a5befca90e38aaf5' => ['deaths' => 1],
        ]))->assertUnauthorized();

        Queue::assertNothingPushed();
        $this->assertDatabaseCount('event_receipts', 0);
    });

    it('returns 422 when the event envelope is missing', function () {
        Queue::fake([IncrementPlayerStatsBatchJob::class]);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/player-stats', [
                'players' => ['069a79f444e94726a5befca90e38aaf5' => ['deaths' => 1]],
            ])
            ->assertInvalid(['event_id', 'event_type', 'payload']);

        Queue::assertNothingPushed();
    });

    it('returns 422 for an invalid Minecraft UUID key without reserving the event', function () {
        Queue::fake([IncrementPlayerStatsBatchJob::class]);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/player-stats', minecraftStatsEnvelope([
                'invalid' => ['deaths' => 1],
            ]))
            ->assertUnprocessable()
            ->assertJson([
                'message' => 'invalid is not a valid Minecraft UUID',
                'errors' => [['invalid is not a valid Minecraft UUID']],
            ]);

        Queue::assertNothingPushed();
        $this->assertDatabaseCount('event_receipts', 0);
    });

    it('returns 422 for a negative or fractional stat increment', function (string $stat, int|float $value) {
        Queue::fake([IncrementPlayerStatsBatchJob::class]);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/player-stats', minecraftStatsEnvelope([
                '069a79f444e94726a5befca90e38aaf5' => [$stat => $value],
            ]))
            ->assertInvalid(["players.069a79f444e94726a5befca90e38aaf5.{$stat}"]);

        Queue::assertNothingPushed();
    })->with([
        'afk_time', 'blocks_placed', 'blocks_destroyed', 'blocks_travelled', 'deaths', 'mob_kills', 'player_kills',
    ])->with(['negative' => -1, 'fractional' => 1.5, 'larger than a stat column can hold' => 2_147_483_648]);

    it('returns 422 when the payload contains keys other than players', function () {
        Queue::fake([IncrementPlayerStatsBatchJob::class]);

        $envelope = minecraftStatsEnvelope(['069a79f444e94726a5befca90e38aaf5' => ['deaths' => 1]]);
        $envelope['payload']['server_id'] = 1;

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/player-stats', $envelope)
            ->assertInvalid(['payload']);

        Queue::assertNothingPushed();
    });
});

describe('dispatch', function () {
    it('reserves the event and dispatches one job carrying every non-zero increment', function () {
        Queue::fake([IncrementPlayerStatsBatchJob::class]);
        $serverToken = ServerToken::factory()->create();
        $players = [
            '069a79f444e94726a5befca90e38aaf5' => [
                'afk_time' => 1,
                'blocks_placed' => 2,
                'blocks_destroyed' => 3,
                'blocks_travelled' => 4,
                'deaths' => 5,
                'mob_kills' => 6,
                'player_kills' => 7,
            ],
            '853c80ef-3c37-49fd-aa49-938b674adae6' => ['player_kills' => 1],
            '61699b2ed3274a019f1e0ea8c3f06bc6' => ['deaths' => 0],
        ];

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/player-stats', minecraftStatsEnvelope($players))
            ->assertOk()
            ->assertExactJson([]);

        $job = Queue::pushed(IncrementPlayerStatsBatchJob::class)->sole();
        expect($job->serverId)->toBe($serverToken->server_id);
        expect($job->eventId)->toBe('5d6e7f80-91a2-4b3c-8d4e-5f6a7b8c9d0e');
        expect($job->payload)->toEqual(['players' => $players]);
        expect($job->increments)->toEqual([
            '069a79f444e94726a5befca90e38aaf5' => new PlayerStatIncrement(1, 2, 3, 4, 5, 6, 7),
            '853c80ef3c3749fdaa49938b674adae6' => new PlayerStatIncrement(playerKills: 1),
        ]);
        $this->assertDatabaseHas('event_receipts', [
            'server_id' => $serverToken->server_id,
            'event_type' => 'minecraft.player_stats',
            'event_id' => '5d6e7f80-91a2-4b3c-8d4e-5f6a7b8c9d0e',
            'response_status' => null,
        ]);
    });

    it('writes a single queued job for a batch of players', function () {
        Config::set('queue.default', 'database');
        $jobInsertQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$jobInsertQueries) {
            if (str_starts_with(strtolower(trim($query->sql)), 'insert into `jobs`')) {
                $jobInsertQueries++;
            }
        });

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/player-stats', minecraftStatsEnvelope([
                '069a79f444e94726a5befca90e38aaf5' => ['afk_time' => 1],
                '853c80ef3c3749fdaa49938b674adae6' => ['blocks_placed' => 2],
            ]))
            ->assertOk();

        expect($jobInsertQueries)->toBe(1);
        $this->assertDatabaseCount('jobs', 1);
    });
});

describe('idempotency', function () {
    it('returns 202 processing without dispatching again while the event is unprocessed', function () {
        Queue::fake([IncrementPlayerStatsBatchJob::class]);
        $serverToken = ServerToken::factory()->create();
        $envelope = minecraftStatsEnvelope(['069a79f444e94726a5befca90e38aaf5' => ['deaths' => 3]]);
        $this->withServerToken($serverToken)->postJson('http://api.localhost/v3/server/ingest/player-stats', $envelope)->assertOk();

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/player-stats', $envelope)
            ->assertAccepted()
            ->assertExactJson(['status' => 'processing'])
            ->assertHeader('X-Server-Event-Processing', 'true');

        Queue::assertPushed(IncrementPlayerStatsBatchJob::class, 1);
        $this->assertDatabaseCount('event_receipts', 1);
    });

    it('applies the stats once and replays the stored result after the job has run', function () {
        Queue::fake([IncrementPlayerStatsBatchJob::class]);
        $player = MinecraftPlayer::factory()->create(['deaths' => 10]);
        $serverToken = ServerToken::factory()->create();
        $envelope = minecraftStatsEnvelope([$player->uuid => ['deaths' => 3]]);
        $this->withServerToken($serverToken)->postJson('http://api.localhost/v3/server/ingest/player-stats', $envelope)->assertOk();
        $job = Queue::pushed(IncrementPlayerStatsBatchJob::class)->sole();

        handleStatsJob($job);
        handleStatsJob($job);

        expect($player->refresh()->deaths)->toBe(13);
        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/player-stats', $envelope)
            ->assertOk()
            ->assertExactJson([])
            ->assertHeader('X-Server-Event-Replayed', 'true');
        Queue::assertPushed(IncrementPlayerStatsBatchJob::class, 1);
        expect($player->refresh()->deaths)->toBe(13);
    });

    it('returns 409 for an event ID reused with a different payload and dispatches nothing for it', function () {
        Queue::fake([IncrementPlayerStatsBatchJob::class]);
        $player = MinecraftPlayer::factory()->create(['deaths' => 0]);
        $serverToken = ServerToken::factory()->create();
        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/player-stats', minecraftStatsEnvelope([$player->uuid => ['deaths' => 3]]))
            ->assertOk();

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/player-stats', minecraftStatsEnvelope([$player->uuid => ['deaths' => 4]]))
            ->assertConflict();

        handleStatsJob(Queue::pushed(IncrementPlayerStatsBatchJob::class)->sole());
        expect($player->refresh()->deaths)->toBe(3);
    });

    it('applies the same event ID from two different servers independently', function () {
        Queue::fake([IncrementPlayerStatsBatchJob::class]);
        $player = MinecraftPlayer::factory()->create(['deaths' => 0]);
        $envelope = minecraftStatsEnvelope([$player->uuid => ['deaths' => 3]]);

        $this->withServerToken(ServerToken::factory()->create())
            ->postJson('http://api.localhost/v3/server/ingest/player-stats', $envelope)
            ->assertOk();
        $this->withServerToken(ServerToken::factory()->create())
            ->postJson('http://api.localhost/v3/server/ingest/player-stats', $envelope)
            ->assertOk();
        Queue::pushed(IncrementPlayerStatsBatchJob::class)->each(handleStatsJob(...));

        Queue::assertPushed(IncrementPlayerStatsBatchJob::class, 2);
        expect($player->refresh()->deaths)->toBe(6);
    });
});
