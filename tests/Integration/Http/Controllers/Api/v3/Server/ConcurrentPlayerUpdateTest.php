<?php

use App\Domains\MinecraftServerEvents\Services\ServerEventIdempotency;
use App\Domains\MinecraftStats\Jobs\IncrementPlayerStatsBatchJob;
use App\Models\CommandExecution;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerKill;
use App\Models\MinecraftVote;
use App\Models\ServerToken;
use Illuminate\Support\Facades\DB;

const CONFLICT_EVENT_ID = '0a1b2c3d-4e5f-4a6b-8c7d-8e9f0a1b2c3d';

/**
 * Changes the player from a second connection right after a transaction first reads it, as the stats job does in
 * production. MariaDB then refuses the transaction's next use of that row, because its snapshot is out of date.
 */
function changePlayerDuringNextTransaction(MinecraftPlayer $player): void
{
    config(['database.connections.concurrent' => config('database.connections.'.config('database.default'))]);
    $changed = false;

    DB::listen(function ($query) use ($player, &$changed): void {
        $readsPlayers = str_starts_with($query->sql, 'select') && str_contains($query->sql, "`{$player->getTable()}`");

        if ($changed || ! $readsPlayers || $query->connection->transactionLevel() === 0) {
            return;
        }

        $changed = true;
        DB::connection('concurrent')
            ->table($player->getTable())
            ->where('id', $player->id)
            ->update(['nickname' => 'changed-concurrently']);
    });
}

// Laravel retries only the outermost transaction, and a second connection sees only committed rows, so these tests
// leave the transaction that wraps each test. RefreshDatabase notices and rebuilds the database for the next test.
beforeEach(fn () => DB::rollBack());

afterEach(fn () => DB::purge('concurrent'));

it('records an event once when its player changes at the same time', function (string $path, Closure $body, string $model, int $status) {
    $player = MinecraftPlayer::factory()->create();
    $victim = MinecraftPlayer::factory()->create();
    $serverToken = ServerToken::factory()->create();
    changePlayerDuringNextTransaction($player);

    $this->withServerToken($serverToken)
        ->postJson("http://api.localhost/v3/server/{$path}", $body($player, $victim))
        ->assertStatus($status);

    expect($player->refresh()->nickname)->toBe('changed-concurrently');
    $this->assertDatabaseCount($model, 1);
    $this->assertDatabaseCount('event_receipts', 1);
})->with([
    'command execution' => [
        'audit/command-executions',
        fn (MinecraftPlayer $player): array => ['events' => [[
            'id' => CONFLICT_EVENT_ID,
            'player_uuid' => $player->uuid,
            'elevation_id' => null,
            'actor_type' => 'player',
            'command_root' => 'say',
            'command_input' => 'say hello',
            'was_op' => false,
            'outcome' => 'success',
            'created_at' => '2026-12-02T16:30:00Z',
        ]]],
        CommandExecution::class,
        200,
    ],
    'player kill' => [
        'stats/kills',
        fn (MinecraftPlayer $player, MinecraftPlayer $victim): array => [
            'event_id' => CONFLICT_EVENT_ID,
            'event_type' => 'minecraft.player_kill',
            'payload' => [
                'attacker_uuid' => $player->uuid,
                'victim_uuid' => $victim->uuid,
                'killed_at' => '2026-12-02T16:30:00Z',
            ],
        ],
        MinecraftPlayerKill::class,
        204,
    ],
    'vote' => [
        'votes',
        fn (MinecraftPlayer $player): array => [
            'event_id' => CONFLICT_EVENT_ID,
            'event_type' => 'minecraft.vote',
            'payload' => [
                'player_uuid' => $player->uuid,
                'service_name' => 'Example',
                'address' => '127.0.0.1',
                'timestamp' => 1796229000000,
            ],
        ],
        MinecraftVote::class,
        201,
    ],
]);

it('adds reserved stats once when the player changes at the same time', function () {
    $player = MinecraftPlayer::factory()->create(['deaths' => 5]);
    $serverId = ServerToken::factory()->create()->server_id;
    $payload = ['players' => [$player->uuid => ['deaths' => 2]]];
    $idempotency = app(ServerEventIdempotency::class);
    $idempotency->reserve($serverId, 'minecraft.player_stats', CONFLICT_EVENT_ID, $payload);
    changePlayerDuringNextTransaction($player);

    IncrementPlayerStatsBatchJob::fromReservedPayload($serverId, CONFLICT_EVENT_ID, $payload)->handle($idempotency);

    expect($player->refresh()->only(['nickname', 'deaths']))
        ->toBe(['nickname' => 'changed-concurrently', 'deaths' => 7]);
});
