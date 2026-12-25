<?php

namespace App\Domains\MinecraftEventBus\Services;

use App\Domains\MinecraftEventBus\Data\ServerEventType;
use App\Domains\MinecraftEventBus\Data\ServerMailEventData;
use App\Models\MinecraftServerEvent;
use App\Models\ServerToken;
use Illuminate\Support\Collection;

/**
 * Keeps events until the Minecraft servers fetch and acknowledge them.
 */
final class ServerEventQueue
{
    /**
     * The most events that a server gets at a time.
     */
    public const BATCH_SIZE = 100;

    /**
     * Servers load current data when they start and when a player joins, so an event has no value after a long outage.
     */
    public const LIFETIME_HOURS = 24;

    /**
     * Players see their mail when they next join, so a late notification has little value.
     */
    public const MAIL_LIFETIME_MINUTES = 10;

    /**
     * Tells every server that something changed. The server then fetches the current data itself.
     *
     * Publish in the same transaction as the change, so that either both are saved or neither is.
     *
     * @param  string|null  $key  What changed, such as a player's UUID. The server handles repeats with the same key once
     */
    public function publishChange(ServerEventType $type, ?string $key = null): void
    {
        // Only servers with a token can fetch events
        $serverIds = ServerToken::query()->distinct()->pluck('server_id');
        $now = now();

        MinecraftServerEvent::insert($serverIds->map(fn (int $serverId): array => [
            'server_id' => $serverId,
            'type' => $type->value,
            'key' => $key,
            'expires_at' => $now->copy()->addHours(self::LIFETIME_HOURS),
            'created_at' => $now,
        ])->all());
    }

    public function publishMail(int $serverId, ServerMailEventData $mail): void
    {
        MinecraftServerEvent::create([
            'server_id' => $serverId,
            'type' => ServerEventType::MAIL_RECEIVED,
            'payload' => $mail->toArray(),
            'expires_at' => now()->addMinutes(self::MAIL_LIFETIME_MINUTES),
        ]);
    }

    /**
     * Removes events that the server handled. It acknowledges each ID, not every event up to an ID, because transactions
     * can commit out of order and an older event could still be unseen.
     *
     * @param  list<int>  $eventIds
     */
    public function acknowledge(int $serverId, array $eventIds): void
    {
        if ($eventIds === []) {
            return;
        }

        MinecraftServerEvent::query()
            ->where('server_id', $serverId)
            ->whereIn('id', $eventIds)
            ->delete();
    }

    /**
     * @return Collection<int, MinecraftServerEvent> Oldest first
     */
    public function pending(int $serverId): Collection
    {
        return MinecraftServerEvent::query()
            ->where('server_id', $serverId)
            ->where('expires_at', '>', now())
            ->orderBy('id')
            ->limit(self::BATCH_SIZE)
            ->get();
    }

    /**
     * @return int The number of events removed
     */
    public function removeExpired(): int
    {
        return MinecraftServerEvent::query()
            ->where('expires_at', '<=', now())
            ->delete();
    }
}
