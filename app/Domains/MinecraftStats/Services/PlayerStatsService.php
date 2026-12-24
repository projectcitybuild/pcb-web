<?php

namespace App\Domains\MinecraftStats\Services;

use App\Core\Data\Exceptions\InvalidInputException;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftWorlds\Services\MinecraftWorldResolver;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerWorldTime;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PlayerStatsService
{
    public function __construct(
        private readonly MinecraftWorldResolver $worlds,
    ) {}

    /**
     * @param  list<array{
     *     player_uuid: string,
     *     world_uuid: string,
     *     game_mode: string,
     *     duration_seconds: int|string
     * }>  $increments
     */
    public function incrementWorldTimes(array $increments): void
    {
        DB::transaction(function () use ($increments): void {
            $players = $this->resolvePlayers($increments);
            $worldTimeIncrements = $this->aggregateIncrements($increments, $players);
            $worldTimesByPair = $this->ensureWorldTimeRecords($worldTimeIncrements);

            $this->applyIncrements($worldTimeIncrements, $worldTimesByPair);
        });
    }

    /**
     * @param  list<array{
     *     player_uuid: string,
     *     world_uuid: string,
     *     game_mode: string,
     *     duration_seconds: int|string
     * }>  $increments
     * @return EloquentCollection<string, MinecraftPlayer>
     */
    private function resolvePlayers(array $increments): EloquentCollection
    {
        $playerUuids = collect($increments)
            ->map(fn (array $increment) => (new MinecraftUUID($increment['player_uuid']))->trimmed())
            ->unique()
            ->values();
        $players = MinecraftPlayer::query()
            ->whereIn('uuid', $playerUuids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('uuid');

        if ($playerUuids->diff($players->keys())->isNotEmpty()) {
            throw new InvalidInputException('increments', 'One or more player UUIDs do not exist.');
        }

        return $players;
    }
    /**
     * @param  list<array{
     *     player_uuid: string,
     *     world_uuid: string,
     *     game_mode: string,
     *     duration_seconds: int|string
     * }>  $increments
     * @param  EloquentCollection<string, MinecraftPlayer>  $players
     * @return array<string, array{
     *     player_id: int,
     *     world_id: int,
     *     creative_time: int,
     *     survival_time: int,
     *     adventure_time: int,
     *     spectator_time: int
     * }>
     */
    private function aggregateIncrements(array $increments, EloquentCollection $players): array
    {
        $worldTimeIncrements = [];
        $worldIds = $this->worlds->idsFor(array_column($increments, 'world_uuid'));

        foreach ($increments as $increment) {
            $playerUuid = (new MinecraftUUID($increment['player_uuid']))->trimmed();
            $player = $players->get($playerUuid);
            $worldId = $worldIds[strtolower($increment['world_uuid'])];
            $pairKey = $player->id.':'.$worldId;
            $worldTimeIncrements[$pairKey] ??= [
                'player_id' => $player->id,
                'world_id' => $worldId,
                'creative_time' => 0,
                'survival_time' => 0,
                'adventure_time' => 0,
                'spectator_time' => 0,
            ];
            $counter = "{$increment['game_mode']}_time";
            $worldTimeIncrements[$pairKey][$counter] += (int) $increment['duration_seconds'];
        }

        return $worldTimeIncrements;
    }

    /**
     * @param  array<string, array{
     *     player_id: int,
     *     world_id: int,
     *     creative_time: int,
     *     survival_time: int,
     *     adventure_time: int,
     *     spectator_time: int
     * }>  $increments
     * @return EloquentCollection<string, MinecraftPlayerWorldTime>
     */
    private function ensureWorldTimeRecords(array $increments): EloquentCollection
    {
        $worldTimeTable = (new MinecraftPlayerWorldTime)->getTable();

        DB::table($worldTimeTable)->insertOrIgnore(array_map(
            fn (array $increment): array => [
                'player_id' => $increment['player_id'],
                'world_id' => $increment['world_id'],
            ],
            array_values($increments),
        ));

        $worldTimesByPair = MinecraftPlayerWorldTime::query()
            ->where(function ($query) use ($increments): void {
                foreach ($increments as $increment) {
                    $query->orWhere(fn ($query) => $query
                        ->where('player_id', $increment['player_id'])
                        ->where('world_id', $increment['world_id']));
                }
            })
            ->get(['id', 'player_id', 'world_id'])
            ->keyBy(fn (MinecraftPlayerWorldTime $worldTime): string => $worldTime->player_id.':'.$worldTime->world_id);

        if ($worldTimesByPair->count() !== count($increments)) {
            throw new RuntimeException('Unable to load player world-time records after inserting them.');
        }

        return $worldTimesByPair;
    }

    /**
     * @param  array<string, array{
     *     player_id: int,
     *     world_id: int,
     *     creative_time: int,
     *     survival_time: int,
     *     adventure_time: int,
     *     spectator_time: int
     * }>  $worldTimeIncrements
     * @param  EloquentCollection<string, MinecraftPlayerWorldTime>  $worldTimesByPair
     */
    private function applyIncrements(array $worldTimeIncrements, EloquentCollection $worldTimesByPair): void
    {
        $incrementsByCounter = [];

        foreach ($worldTimeIncrements as $pairKey => $increment) {
            $worldTimeId = $worldTimesByPair->get($pairKey)->id;

            foreach (['creative_time', 'survival_time', 'adventure_time', 'spectator_time'] as $counter) {
                if ($increment[$counter] > 0) {
                    $incrementsByCounter[$counter][$worldTimeId] = $increment[$counter];
                }
            }
        }

        $updates = [];
        $bindings = [];

        foreach ($incrementsByCounter as $counter => $counterIncrements) {
            $cases = [];

            foreach ($counterIncrements as $worldTimeId => $duration) {
                $cases[] = 'WHEN ? THEN ?';
                $bindings[] = $worldTimeId;
                $bindings[] = $duration;
            }

            $updates[] = "{$counter} = {$counter} + CASE id ".implode(' ', $cases).' ELSE 0 END';
        }

        $worldTimeIds = $worldTimesByPair->pluck('id')->all();
        $bindings = [...$bindings, ...$worldTimeIds];

        $worldTimeTable = (new MinecraftPlayerWorldTime)->getTable();

        DB::update(
            "UPDATE {$worldTimeTable} SET ".implode(', ', $updates)
                .' WHERE id IN ('.implode(', ', array_fill(0, count($worldTimeIds), '?')).')',
            $bindings,
        );
    }
}
