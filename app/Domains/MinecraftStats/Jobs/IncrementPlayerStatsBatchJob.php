<?php

namespace App\Domains\MinecraftStats\Jobs;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftServerEvents\Services\ServerEventIdempotency;
use App\Domains\MinecraftStats\Data\PlayerStatIncrement;
use App\Models\MinecraftPlayer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class IncrementPlayerStatsBatchJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, PlayerStatIncrement>  $increments
     */
    public function __construct(
        public int $serverId,
        public string $eventId,
        public array $payload,
        public array $increments,
    ) {}

    public function handle(ServerEventIdempotency $idempotency): void
    {
        $idempotency->executeReserved(
            scope: $this->serverId,
            eventType: 'minecraft.player_stats',
            eventId: $this->eventId,
            payload: $this->payload,
            operation: function (): array {
                $minecraftUuids = [];
                foreach (array_keys($this->increments) as $uuid) {
                    $minecraftUuids[$uuid] = new MinecraftUUID($uuid);
                }

                $players = MinecraftPlayer::query()
                    ->whereIn('uuid', array_map(fn (MinecraftUUID $uuid) => $uuid->trimmed(), $minecraftUuids))
                    ->get()
                    ->keyBy('uuid');

                foreach ($this->increments as $uuid => $increment) {
                    $minecraftUuid = $minecraftUuids[$uuid];
                    $player = $players->get($minecraftUuid->trimmed())
                        ?? MinecraftPlayer::firstOrCreate($minecraftUuid);

                    $this->applyIncrement($player, $increment);
                }

                return [];
            },
        );
    }

    /**
     * The largest value each stat column can hold. Totals stop at the maximum instead of overflowing, because an
     * overflow would fail the event on every retry and block its reservation forever.
     */
    private const array COLUMN_MAXIMUMS = [
        'afk_time' => 2147483647,
        'blocks_placed' => 2147483647,
        'blocks_destroyed' => 2147483647,
        'blocks_travelled' => 2147483647,
        'deaths' => 4294967295,
        'mob_kills' => 4294967295,
        'player_kills' => 4294967295,
    ];

    private function applyIncrement(MinecraftPlayer $player, PlayerStatIncrement $increment): void
    {
        $amounts = [
            'afk_time' => $increment->afkTime,
            'blocks_placed' => $increment->blocksPlaced,
            'blocks_destroyed' => $increment->blocksDestroyed,
            'blocks_travelled' => $increment->blocksTravelled,
            'deaths' => $increment->deaths,
            'mob_kills' => $increment->mobKills,
            'player_kills' => $increment->playerKills,
        ];

        $columns = [];
        foreach ($amounts as $column => $amount) {
            $maximum = self::COLUMN_MAXIMUMS[$column];
            // Both values are integers, so interpolating them is safe. Adding in the database keeps it atomic.
            $columns[$column] = DB::raw(sprintf('LEAST(%s + %d, %d)', $column, $amount, $maximum));
        }
        $columns['updated_at'] = now();

        MinecraftPlayer::query()->whereKey($player->getKey())->update($columns);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromReservedPayload(
        int $serverId,
        string $eventId,
        array $payload,
    ): self {
        $increments = [];

        foreach ($payload['players'] ?? [] as $uuid => $stats) {
            $increments[(new MinecraftUUID($uuid))->trimmed()] = new PlayerStatIncrement(
                afkTime: (int) ($stats['afk_time'] ?? 0),
                blocksPlaced: (int) ($stats['blocks_placed'] ?? 0),
                blocksDestroyed: (int) ($stats['blocks_destroyed'] ?? 0),
                blocksTravelled: (int) ($stats['blocks_travelled'] ?? 0),
                deaths: (int) ($stats['deaths'] ?? 0),
                mobKills: (int) ($stats['mob_kills'] ?? 0),
                playerKills: (int) ($stats['player_kills'] ?? 0),
            );
        }

        return new self($serverId, $eventId, $payload, $increments);
    }
}
