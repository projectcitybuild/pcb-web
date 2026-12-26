<?php

namespace App\Domains\Analytics\Queries;

use App\Core\Data\DayRange;
use App\Domains\MinecraftCommands\Data\CommandActorType;
use App\Models\CommandExecution;
use App\Models\MinecraftPlayerTeleport;
use App\Models\MinecraftWarp;
use App\Models\MinecraftWorld;
use Illuminate\Database\Eloquent\Builder;

/**
 * Where players go. Only recent teleports of a player are kept, so numbers of teleports can be too low for players who
 * teleport a lot. Warps are counted from commands instead, which are all kept for a year.
 */
final class PlacePopularityQuery
{
    private const WORLD_LIMIT = 10;
    private const ROUTE_LIMIT = 10;
    private const WARP_LIMIT = 20;

    /**
     * How many different players teleported into each world from another world, most first.
     *
     * @return array{totalPlayers: int, worlds: list<array{uuid: string, name: string|null, players: int}>}
     */
    public function worlds(DayRange $range): array
    {
        return [
            'totalPlayers' => $this->teleportsBetweenWorlds($range)->distinct()->count('player_id'),
            'worlds' => $this->teleportsBetweenWorlds($range)
                ->join('minecraft_worlds', 'minecraft_worlds.id', '=', 'to_world_id')
                ->selectRaw('minecraft_worlds.uuid, minecraft_worlds.name, COUNT(DISTINCT player_id) AS players')
                ->groupBy('minecraft_worlds.id', 'minecraft_worlds.uuid', 'minecraft_worlds.name')
                ->orderByDesc('players')
                ->orderBy('minecraft_worlds.uuid')
                ->limit(self::WORLD_LIMIT)
                ->toBase()
                ->get()
                ->map(fn (object $row): array => [
                    ...$this->world($row->uuid, $row->name),
                    'players' => (int) $row->players,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * The most common teleports from one world to another.
     *
     * @return list<array{from: array{uuid: string, name: string|null}, to: array{uuid: string, name: string|null}, teleports: int, players: int}>
     */
    public function routes(DayRange $range): array
    {
        return $this->teleportsBetweenWorlds($range)
            ->join('minecraft_worlds AS from_worlds', 'from_worlds.id', '=', 'from_world_id')
            ->join('minecraft_worlds AS to_worlds', 'to_worlds.id', '=', 'to_world_id')
            ->selectRaw(
                'from_worlds.uuid AS from_uuid, from_worlds.name AS from_name, to_worlds.uuid AS to_uuid, to_worlds.name AS to_name, '
                    .'COUNT(*) AS teleports, COUNT(DISTINCT player_id) AS players',
            )
            ->groupBy('from_worlds.uuid', 'from_worlds.name', 'to_worlds.uuid', 'to_worlds.name')
            ->orderByDesc('teleports')
            ->orderBy('from_uuid')
            ->orderBy('to_uuid')
            ->limit(self::ROUTE_LIMIT)
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                'from' => $this->world($row->from_uuid, $row->from_name),
                'to' => $this->world($row->to_uuid, $row->to_name),
                'teleports' => (int) $row->teleports,
                'players' => (int) $row->players,
            ])
            ->values()
            ->all();
    }

    /**
     * How often players ran `/warp` for each warp that exists now. Servers do not report whether a command worked, so
     * names without a warp are counted apart: they are mistyped, or their warp was renamed or deleted.
     *
     * @return array{popular: list<array{name: string, uses: int, players: int}>, unused: list<string>, unknownUses: int}
     */
    public function warps(DayRange $range): array
    {
        $usage = [];
        $commands = CommandExecution::query()
            ->where('command_root', 'warp')
            ->where('actor_type', CommandActorType::PLAYER)
            ->where('created_at', '>=', $range->startsAt())
            ->where('created_at', '<', $range->endsAt())
            ->selectRaw('command_input, player_id, COUNT(*) AS uses')
            ->groupBy('command_input', 'player_id')
            ->toBase()
            ->cursor();

        foreach ($commands as $command) {
            $name = $this->warpName((string) $command->command_input);
            if ($name === '') {
                continue;
            }
            $usage[$name] ??= ['uses' => 0, 'players' => []];
            $usage[$name]['uses'] += (int) $command->uses;
            // A deleted player keeps their commands, but no longer has an ID.
            if ($command->player_id !== null) {
                $usage[$name]['players'][$command->player_id] = true;
            }
        }

        $warps = MinecraftWarp::query()
            ->orderBy('name')
            ->pluck('name')
            ->map(fn (string $name): array => [
                'name' => $name,
                'uses' => $usage[mb_strtolower($name)]['uses'] ?? 0,
                'players' => count($usage[mb_strtolower($name)]['players'] ?? []),
            ]);
        [$used, $unused] = $warps->partition(fn (array $warp): bool => $warp['uses'] > 0);

        return [
            'popular' => $used->sortByDesc('uses')->take(self::WARP_LIMIT)->values()->all(),
            'unused' => $unused->pluck('name')->values()->all(),
            'unknownUses' => array_sum(array_column($usage, 'uses')) - (int) $used->sum('uses'),
        ];
    }

    /**
     * @return Builder<MinecraftPlayerTeleport>
     */
    private function teleportsBetweenWorlds(DayRange $range): Builder
    {
        return MinecraftPlayerTeleport::query()
            ->where('teleported_at', '>=', $range->startsAt())
            ->where('teleported_at', '<', $range->endsAt())
            ->whereColumn('from_world_id', '!=', 'to_world_id');
    }

    /**
     * The name in a command such as `warp spawn`, `pcbridge:warp Spawn` or `warp "spawn"`.
     */
    private function warpName(string $commandInput): string
    {
        $arguments = preg_split('/\s+/', trim($commandInput), 2)[1] ?? '';

        return mb_strtolower(trim($arguments, " \"'"));
    }

    /**
     * @return array{uuid: string, name: string|null}
     */
    private function world(string $uuid, string $name): array
    {
        return ['uuid' => $uuid, 'name' => $name === MinecraftWorld::placeholderName($uuid) ? null : $name];
    }
}
