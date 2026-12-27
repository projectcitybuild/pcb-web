<?php

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerWorldTime;
use Illuminate\Support\Facades\DB;

const EMPTY_PLAYER_STATS = [
    'play_time' => 0,
    'afk_time' => 0,
    'sessions' => 0,
    'blocks_placed' => 0,
    'blocks_destroyed' => 0,
    'blocks_travelled' => 0,
    'deaths' => 0,
    'mob_kills' => 0,
    'player_kills' => 0,
];

beforeEach(function () {
    $this->snapshotAt = function (string $time): void {
        $this->travelTo($time);
        $this->artisan('minecraft-stats:snapshot')->assertSuccessful();
    };
    $this->statSnapshots = fn (MinecraftPlayer $player, string $column): array => DB::table('minecraft_player_stat_snapshots')
        ->where('player_id', $player->id)
        ->orderBy('date')
        ->pluck($column, 'date')
        ->all();
});

it('keeps the totals of the day that just ended', function () {
    $stats = [
        'play_time' => 1,
        'afk_time' => 2,
        'sessions' => 3,
        'blocks_placed' => 4,
        'blocks_destroyed' => 5,
        'blocks_travelled' => 6,
        'deaths' => 7,
        'mob_kills' => 8,
        'player_kills' => 9,
    ];
    $player = MinecraftPlayer::factory()->create($stats);
    $worldTime = MinecraftPlayerWorldTime::factory()->create([
        'player_id' => $player->id,
        'creative_time' => 10,
        'survival_time' => 11,
        'adventure_time' => 12,
        'spectator_time' => 13,
    ]);

    ($this->snapshotAt)('2026-07-15 00:00:00');

    $this->assertDatabaseHas('minecraft_player_stat_snapshots', ['player_id' => $player->id, 'date' => '2026-07-14', ...$stats]);
    $this->assertDatabaseHas('minecraft_player_world_time_snapshots', [
        'player_id' => $player->id,
        'world_id' => $worldTime->world_id,
        'date' => '2026-07-14',
        'creative_time' => 10,
        'survival_time' => 11,
        'adventure_time' => 12,
        'spectator_time' => 13,
    ]);
});

it('only adds a snapshot for players and worlds whose totals changed', function () {
    $active = MinecraftPlayer::factory()->create([...EMPTY_PLAYER_STATS, 'blocks_placed' => 10]);
    $idle = MinecraftPlayer::factory()->create([...EMPTY_PLAYER_STATS, 'blocks_placed' => 10]);
    $neverPlayed = MinecraftPlayer::factory()->create(EMPTY_PLAYER_STATS);
    [$visited, $other] = MinecraftPlayerWorldTime::factory()->count(2)->create(['player_id' => $active->id, 'survival_time' => 60]);

    ($this->snapshotAt)('2026-07-15 00:00:00');
    ($this->snapshotAt)('2026-07-16 00:00:00');
    $active->update(['blocks_placed' => 25]);
    $visited->update(['survival_time' => 90]);
    ($this->snapshotAt)('2026-07-17 00:00:00');

    $worldDates = fn (MinecraftPlayerWorldTime $worldTime): array => DB::table('minecraft_player_world_time_snapshots')
        ->where('world_id', $worldTime->world_id)
        ->orderBy('date')
        ->pluck('survival_time', 'date')
        ->all();
    expect(($this->statSnapshots)($active, 'blocks_placed'))->toBe(['2026-07-14' => 10, '2026-07-16' => 25])
        ->and(($this->statSnapshots)($idle, 'blocks_placed'))->toBe(['2026-07-14' => 10])
        ->and(($this->statSnapshots)($neverPlayed, 'blocks_placed'))->toBe([])
        ->and($worldDates($visited))->toBe(['2026-07-14' => 60, '2026-07-16' => 90])
        ->and($worldDates($other))->toBe(['2026-07-14' => 60]);
});

it('does not replace a snapshot when it runs again later that day', function () {
    $player = MinecraftPlayer::factory()->create([...EMPTY_PLAYER_STATS, 'deaths' => 1]);

    ($this->snapshotAt)('2026-07-15 00:00:00');
    $player->update(['deaths' => 5]);
    ($this->snapshotAt)('2026-07-15 18:00:00');
    ($this->snapshotAt)('2026-07-16 00:00:00');

    expect(($this->statSnapshots)($player, 'deaths'))->toBe(['2026-07-14' => 1, '2026-07-15' => 5]);
});

it('does not count the progress of today for a player who was idle yesterday when it runs again', function (int $deathsOfOtherPlayer) {
    MinecraftPlayer::factory()->create([...EMPTY_PLAYER_STATS, 'deaths' => $deathsOfOtherPlayer]);
    $idle = MinecraftPlayer::factory()->create(EMPTY_PLAYER_STATS);

    ($this->snapshotAt)('2026-07-15 00:00:00');
    $idle->update(['deaths' => 2]);
    ($this->snapshotAt)('2026-07-15 00:10:00');
    ($this->snapshotAt)('2026-07-16 00:00:00');

    expect(($this->statSnapshots)($idle, 'deaths'))->toBe(['2026-07-15' => 2]);
})->with([
    'another player was active' => 1,
    'nobody was active' => 0,
]);
