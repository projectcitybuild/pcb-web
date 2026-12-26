<?php

use App\Domains\MinecraftPlayers\Jobs\FetchPlayerAliasJob;
use App\Domains\MinecraftServerEvents\Services\ServerEventIdempotency;
use App\Domains\MinecraftStats\Data\PlayerStatIncrement;
use App\Domains\MinecraftStats\Jobs\IncrementPlayerStatsBatchJob;
use App\Models\MinecraftPlayer;
use App\Models\ServerToken;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\HttpKernel\Exception\HttpException;

const STATS_JOB_EVENT_ID = '0f1e2d3c-4b5a-4968-8776-655443322110';

/**
 * @param  array<string, array<string, int>>  $players
 */
function reservedStatsJob(int $serverId, array $players): IncrementPlayerStatsBatchJob
{
    $payload = ['players' => $players];
    app(ServerEventIdempotency::class)->reserve($serverId, 'minecraft.player_stats', STATS_JOB_EVENT_ID, $payload);

    return IncrementPlayerStatsBatchJob::fromReservedPayload($serverId, STATS_JOB_EVENT_ID, $payload);
}

it('adds every stat to the player totals', function () {
    $this->freezeTime(function ($now) {
        $now->setMicroseconds(0);
        $player = MinecraftPlayer::factory()->create([
            'afk_time' => 1,
            'blocks_placed' => 2,
            'blocks_destroyed' => 3,
            'blocks_travelled' => 4,
            'deaths' => 5,
            'mob_kills' => 6,
            'player_kills' => 7,
            'updated_at' => '2026-01-01 00:00:00',
        ]);
        $job = reservedStatsJob(ServerToken::factory()->create()->server_id, [$player->uuid => [
            'afk_time' => 10,
            'blocks_placed' => 20,
            'blocks_destroyed' => 30,
            'blocks_travelled' => 40,
            'deaths' => 50,
            'mob_kills' => 60,
            'player_kills' => 70,
        ]]);

        $job->handle(app(ServerEventIdempotency::class));

        expect($player->refresh()->only([
            'afk_time', 'blocks_placed', 'blocks_destroyed', 'blocks_travelled', 'deaths', 'mob_kills', 'player_kills',
        ]))->toEqual([
            'afk_time' => 11,
            'blocks_placed' => 22,
            'blocks_destroyed' => 33,
            'blocks_travelled' => 44,
            'deaths' => 55,
            'mob_kills' => 66,
            'player_kills' => 77,
        ]);
        expect($player->updated_at)->toEqual($now);
    });
});

it('leaves stats that are absent from the payload unchanged', function () {
    $player = MinecraftPlayer::factory()->create([
        'afk_time' => 11,
        'blocks_placed' => 12,
        'blocks_destroyed' => 13,
        'blocks_travelled' => 14,
        'deaths' => 15,
        'mob_kills' => 16,
        'player_kills' => 17,
    ]);
    $job = reservedStatsJob(ServerToken::factory()->create()->server_id, [$player->uuid => ['deaths' => 1]]);

    $job->handle(app(ServerEventIdempotency::class));

    expect($player->refresh()->only([
        'afk_time', 'blocks_placed', 'blocks_destroyed', 'blocks_travelled', 'deaths', 'mob_kills', 'player_kills',
    ]))->toEqual([
        'afk_time' => 11,
        'blocks_placed' => 12,
        'blocks_destroyed' => 13,
        'blocks_travelled' => 14,
        'deaths' => 16,
        'mob_kills' => 16,
        'player_kills' => 17,
    ]);
});

it('creates players that do not exist yet', function () {
    Queue::fake([FetchPlayerAliasJob::class]);
    $job = reservedStatsJob(ServerToken::factory()->create()->server_id, [
        '069a79f4-44e9-4726-a5be-fca90e38aaf5' => ['deaths' => 4],
    ]);

    $job->handle(app(ServerEventIdempotency::class));

    $this->assertDatabaseHas(MinecraftPlayer::class, ['uuid' => '069a79f444e94726a5befca90e38aaf5', 'deaths' => 4]);
    Queue::assertPushed(FetchPlayerAliasJob::class, 1);
});

it('looks up existing players in a single query', function () {
    $players = MinecraftPlayer::factory()->count(3)->create(['deaths' => 1]);
    $job = reservedStatsJob(
        ServerToken::factory()->create()->server_id,
        $players->mapWithKeys(fn (MinecraftPlayer $player) => [$player->uuid => ['deaths' => 2]])->all(),
    );
    $playerSelects = 0;
    DB::listen(function (QueryExecuted $query) use (&$playerSelects) {
        if (str_starts_with(strtolower($query->sql), 'select') && str_contains($query->sql, '`minecraft_players`')) {
            $playerSelects++;
        }
    });

    $job->handle(app(ServerEventIdempotency::class));

    expect($playerSelects)->toBe(1);
    expect($players->map(fn (MinecraftPlayer $player) => $player->refresh()->deaths)->all())->toBe([3, 3, 3]);
});

it('completes the reservation with an empty result and clears its processing payload', function () {
    $player = MinecraftPlayer::factory()->create();
    $serverId = ServerToken::factory()->create()->server_id;
    $job = reservedStatsJob($serverId, [$player->uuid => ['deaths' => 1]]);

    $job->handle(app(ServerEventIdempotency::class));

    $this->assertDatabaseHas('event_receipts', [
        'server_id' => $serverId,
        'event_type' => 'minecraft.player_stats',
        'event_id' => STATS_JOB_EVENT_ID,
        'processing_payload' => null,
        'response_body' => '[]',
        'response_status' => 200,
    ]);
});

it('applies the increments only once when the job is delivered twice', function () {
    $player = MinecraftPlayer::factory()->create(['deaths' => 0]);
    $job = reservedStatsJob(ServerToken::factory()->create()->server_id, [$player->uuid => ['deaths' => 2]]);

    $job->handle(app(ServerEventIdempotency::class));
    $job->handle(app(ServerEventIdempotency::class));

    expect($player->refresh()->deaths)->toBe(2);
});

it('throws a 409 and applies nothing when the job payload differs from the reservation', function () {
    $player = MinecraftPlayer::factory()->create(['deaths' => 0]);
    $serverId = ServerToken::factory()->create()->server_id;
    reservedStatsJob($serverId, [$player->uuid => ['deaths' => 2]]);
    $tamperedJob = IncrementPlayerStatsBatchJob::fromReservedPayload($serverId, STATS_JOB_EVENT_ID, [
        'players' => [$player->uuid => ['deaths' => 5]],
    ]);

    expect(fn () => $tamperedJob->handle(app(ServerEventIdempotency::class)))
        ->toThrow(fn (HttpException $exception) => expect($exception->getStatusCode())->toBe(409));

    expect($player->refresh()->deaths)->toBe(0);
});

it('rolls back every increment and keeps the reservation recoverable when one player update fails', function () {
    Queue::fake([FetchPlayerAliasJob::class]);
    $firstPlayer = MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5', 'deaths' => 1]);
    $serverId = ServerToken::factory()->create()->server_id;
    $job = reservedStatsJob($serverId, [
        $firstPlayer->uuid => ['deaths' => 2],
        'f84c6a790a4e45e0879bcd49ebd4c4e2' => ['deaths' => 1],
    ]);
    MinecraftPlayer::creating(fn () => throw new RuntimeException('database unavailable'));

    expect(fn () => $job->handle(app(ServerEventIdempotency::class)))->toThrow(RuntimeException::class, 'database unavailable');

    expect($firstPlayer->refresh()->deaths)->toBe(1);
    $this->assertDatabaseHas('event_receipts', [
        'server_id' => $serverId,
        'event_id' => STATS_JOB_EVENT_ID,
        'response_body' => null,
    ]);
    $this->assertDatabaseMissing('event_receipts', ['event_id' => STATS_JOB_EVENT_ID, 'processing_payload' => null]);
});

it('stops each total at its column maximum instead of overflowing', function () {
    $player = MinecraftPlayer::factory()->create([
        'blocks_travelled' => 2_147_483_640,
        'deaths' => 4_294_967_290,
        'mob_kills' => 5,
    ]);
    $job = reservedStatsJob(ServerToken::factory()->create()->server_id, [
        $player->uuid => ['blocks_travelled' => 100, 'deaths' => 100, 'mob_kills' => 1],
    ]);

    $job->handle(app(ServerEventIdempotency::class));

    $player->refresh();
    expect($player->blocks_travelled)->toBe(2_147_483_647)
        ->and($player->deaths)->toBe(4_294_967_295)
        ->and($player->mob_kills)->toBe(6);
});

it('processes and records an event that was never reserved', function () {
    $player = MinecraftPlayer::factory()->create(['deaths' => 0]);
    $serverId = ServerToken::factory()->create()->server_id;
    $job = new IncrementPlayerStatsBatchJob(
        serverId: $serverId,
        eventId: STATS_JOB_EVENT_ID,
        payload: ['players' => [$player->uuid => ['deaths' => 2]]],
        increments: [$player->uuid => new PlayerStatIncrement(deaths: 2)],
    );

    $job->handle(app(ServerEventIdempotency::class));
    $job->handle(app(ServerEventIdempotency::class));

    expect($player->refresh()->deaths)->toBe(2);
    $this->assertDatabaseHas('event_receipts', ['server_id' => $serverId, 'event_id' => STATS_JOB_EVENT_ID, 'response_status' => 200]);
});

it('rebuilds increments from a reserved payload with dashed UUIDs and missing stats as zero', function () {
    $job = IncrementPlayerStatsBatchJob::fromReservedPayload(7, STATS_JOB_EVENT_ID, [
        'players' => ['069a79f4-44e9-4726-a5be-fca90e38aaf5' => ['deaths' => '3', 'player_kills' => 1]],
    ]);

    expect($job->serverId)->toBe(7);
    expect($job->eventId)->toBe(STATS_JOB_EVENT_ID);
    expect($job->increments)->toEqual([
        '069a79f444e94726a5befca90e38aaf5' => new PlayerStatIncrement(deaths: 3, playerKills: 1),
    ]);
});
