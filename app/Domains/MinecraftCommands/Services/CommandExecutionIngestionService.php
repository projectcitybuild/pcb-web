<?php

namespace App\Domains\MinecraftCommands\Services;

use App\Core\Data\Exceptions\InvalidInputException;
use App\Core\Domains\Idempotency\EventIdempotency;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftCommands\Data\CommandExecutionEventData;
use App\Domains\MinecraftServerEvents\Services\ServerEventIdempotency;
use App\Domains\MinecraftWorlds\Services\MinecraftWorldResolver;
use App\Models\CommandExecution;
use App\Models\MinecraftPlayer;
use App\Models\PlayerOpElevation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CommandExecutionIngestionService
{
    public function __construct(
        private readonly ServerEventIdempotency $idempotency,
        private readonly MinecraftWorldResolver $worlds,
    ) {}

    /**
     * @param  list<CommandExecutionEventData>  $events
     * @return array{accepted: int, duplicated: int, rejected: int, errors: array<string, array<int, string>>}
     */
    public function ingest(array $events, int $serverId): array
    {
        return DB::transaction(function () use ($events, $serverId): array {
            $elevationIds = collect($events)
                ->pluck('elevationId')
                ->filter()
                ->unique()
                ->all();

            $elevations = PlayerOpElevation::query()
                ->with('player:id,uuid')
                ->whereIn('id', $elevationIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $playerUuids = collect($events)
                ->pluck('playerUuid')
                ->filter()
                ->map(fn (string $uuid): string => (new MinecraftUUID($uuid))->trimmed())
                ->unique()
                ->values();
            $playerIdsByUuid = MinecraftPlayer::query()
                ->whereIn('uuid', $playerUuids)
                ->pluck('id', 'uuid');

            $worldIds = $this->worlds->idsFor(array_column($events, 'worldUuid'));

            $rows = array_map(function (CommandExecutionEventData $event) use ($playerIdsByUuid): array {
                $playerUuid = $event->playerUuid !== null
                    ? (new MinecraftUUID($event->playerUuid))->trimmed()
                    : null;

                return [
                    'id' => $event->id,
                    'player_id' => $playerUuid !== null ? $playerIdsByUuid->get($playerUuid) : null,
                    'elevation_id' => $event->elevationId,
                    'world_uuid' => $event->worldUuid,
                    'actor_type' => $event->actorType->value,
                    'command_root' => $event->commandRoot,
                    'command_input' => $event->commandInput,
                    'x' => $event->x,
                    'y' => $event->y,
                    'z' => $event->z,
                    'pitch' => $event->pitch,
                    'yaw' => $event->yaw,
                    'was_op' => $event->wasOp,
                    'outcome' => $event->outcome?->value,
                    'created_at' => $event->createdAt->utc()->toDateTimeString(),
                ];
            }, $events);

            $accepted = 0;
            $rejected = 0;
            $errors = [];
            foreach ($rows as $index => $row) {
                $event = $events[$index];
                $eventId = $row['id'];
                // The payload is hashed from what the server sent, not the player_id resolved from it, because the
                // player row may be created between a first delivery and its retry.
                $payload = $row;
                unset($payload['id'], $payload['player_id']);
                $payload['player_uuid'] = $event->playerUuid !== null
                    ? (new MinecraftUUID($event->playerUuid))->trimmed()
                    : null;
                try {
                    $response = $this->idempotency->execute(
                        scope: $serverId,
                        eventType: 'minecraft.command_execution',
                        eventId: $eventId,
                        payload: $payload,
                        operation: function () use ($event, $elevations, $index, $row, $worldIds): array {
                            if ($event->elevationId !== null) {
                                $elevation = $elevations->get($event->elevationId);
                                $eventPlayerUuid = $event->playerUuid !== null
                                    ? MinecraftUUID::tryParse($event->playerUuid)
                                    : null;
                                $elevationPlayerUuid = $elevation?->player?->uuid !== null
                                    ? MinecraftUUID::tryParse($elevation->player->uuid)
                                    : null;

                                if (
                                    $elevation === null ||
                                    $eventPlayerUuid === null ||
                                    $elevationPlayerUuid === null ||
                                    $eventPlayerUuid->trimmed() !== $elevationPlayerUuid->trimmed()
                                ) {
                                    throw new InvalidInputException(
                                        "events.{$index}.elevation_id",
                                        'The elevation must belong to the supplied player UUID.',
                                    );
                                }
                            }

                            // The row keeps the world UUID until here, so that the payload hash still matches
                            // events that were received before worlds were referred to by id.
                            $columns = Arr::except($row, 'world_uuid');
                            $columns['world_id'] = $event->worldUuid === null
                                ? null
                                : $worldIds[strtolower($event->worldUuid)];

                            return [
                                'inserted' => CommandExecution::query()->insertOrIgnore([$columns]),
                            ];
                        },
                    );
                } catch (InvalidInputException $exception) {
                    $errors = array_merge($errors, $exception->errors());
                    $rejected++;
                    continue;
                }
                $result = $response->getData(true);
                if (! $response->headers->has('X-Server-Event-Replayed')) {
                    $accepted += (int) ($result['inserted'] ?? 0);
                }
            }

            return [
                'accepted' => $accepted,
                'duplicated' => count($events) - $accepted - $rejected,
                'rejected' => $rejected,
                'errors' => $errors,
            ];
        }, attempts: EventIdempotency::TRANSACTION_ATTEMPTS);
    }
}
