<?php

namespace App\Domains\MinecraftStats\UseCases;

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerWorldTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the running totals of players as they were at the end of a day, for every player whose totals changed.
 */
final class SnapshotPlayerStats
{
    private const STAT_COLUMNS = [
        'play_time',
        'afk_time',
        'sessions',
        'blocks_placed',
        'blocks_destroyed',
        'blocks_travelled',
        'deaths',
        'mob_kills',
        'player_kills',
    ];
    private const WORLD_TIME_COLUMNS = [
        'creative_time',
        'survival_time',
        'adventure_time',
        'spectator_time',
    ];
    private const TRANSACTION_ATTEMPTS = 3;

    /**
     * Totals are only known as they are now, so this has to run right after the day ends. A day that is already
     * complete is left alone, so that running this again later does not move the progress of today into that day.
     *
     * @return int The number of snapshots added
     */
    public function execute(CarbonImmutable $day): int
    {
        // Reading the totals can lose a race with server events that update them. Only a transaction is retried.
        return DB::transaction(fn (): int => $this->snapshotDay($day), attempts: self::TRANSACTION_ATTEMPTS);
    }

    private function snapshotDay(CarbonImmutable $day): int
    {
        // Also when nothing changed that day, because a later run would then find the progress of today
        if (DB::table('minecraft_player_snapshot_days')->insertOrIgnore(['date' => $day->toDateString()]) === 0) {
            return 0;
        }

        return $this->snapshot(
            totals: MinecraftPlayer::query()->toBase()->select(['id AS player_id', ...self::STAT_COLUMNS]),
            table: 'minecraft_player_stat_snapshots',
            keys: ['player_id'],
            columns: self::STAT_COLUMNS,
            day: $day,
        ) + $this->snapshot(
            totals: MinecraftPlayerWorldTime::query()->toBase()->select(['player_id', 'world_id', ...self::WORLD_TIME_COLUMNS]),
            table: 'minecraft_player_world_time_snapshots',
            keys: ['player_id', 'world_id'],
            columns: self::WORLD_TIME_COLUMNS,
            day: $day,
        );
    }

    /**
     * @param  list<string>  $keys  The columns that identify whose totals they are
     * @param  list<string>  $columns  The columns with the totals
     */
    private function snapshot(Builder $totals, string $table, array $keys, array $columns, CarbonImmutable $day): int
    {
        $latestDates = DB::table($table)
            ->select($keys)
            ->selectRaw('MAX(date) AS date')
            ->groupBy($keys);

        $changedTotals = DB::query()
            ->fromSub($totals, 'totals')
            ->leftJoinSub($latestDates, 'latest_dates', fn (JoinClause $join) => $this->joinOnKeys($join, 'latest_dates', $keys))
            ->leftJoin("{$table} AS latest", fn (JoinClause $join) => $this->joinOnKeys($join, 'latest', $keys)
                ->on('latest.date', '=', 'latest_dates.date'))
            // Without an earlier snapshot, a player who has not done anything yet is not worth a row.
            ->where(function (Builder $query) use ($columns): void {
                foreach ($columns as $column) {
                    $query->orWhereRaw("totals.{$column} != COALESCE(latest.{$column}, 0)");
                }
            })
            ->select(array_map(fn (string $column): string => "totals.{$column}", [...$keys, ...$columns]))
            ->selectRaw('? AS date', [$day->toDateString()]);

        return DB::table($table)->insertOrIgnoreUsing([...$keys, ...$columns, 'date'], $changedTotals);
    }

    /**
     * @param  list<string>  $keys
     */
    private function joinOnKeys(JoinClause $join, string $table, array $keys): JoinClause
    {
        foreach ($keys as $key) {
            $join->on("{$table}.{$key}", '=', "totals.{$key}");
        }

        return $join;
    }
}
