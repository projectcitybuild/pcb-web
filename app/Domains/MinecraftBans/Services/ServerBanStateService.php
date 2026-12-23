<?php

namespace App\Domains\MinecraftBans\Services;

use App\Core\Data\Exceptions\ConflictException;
use App\Core\Data\Exceptions\UnavailableException;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftBans\Data\PlayerBanEventStatus;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ServerBanStateService
{
    /**
     * Apply a web-originated mutation while holding every affected server/player state lock.
     *
     * @param  array<int, string>  $bannedUuids
     * @param  Closure(): mixed  $operation
     */
    public function applyAdminMutation(array $bannedUuids, Closure $operation): mixed
    {
        $bannedUuids = array_values(array_unique(array_map(
            static fn (string $uuid): string => strtolower((new MinecraftUUID($uuid))->full()),
            $bannedUuids,
        )));
        sort($bannedUuids);

        if ($bannedUuids === []) {
            throw new \InvalidArgumentException('At least one banned player UUID is required.');
        }

        return DB::transaction(function () use ($bannedUuids, $operation): mixed {
            $serverIds = DB::table('minecraft_servers')
                ->orderBy('id')
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
            $now = now();

            foreach ($serverIds as $serverId) {
                foreach ($bannedUuids as $bannedUuid) {
                    DB::table('minecraft_server_ban_states')->insertOrIgnore([
                        'server_id' => $serverId,
                        'banned_uuid' => $bannedUuid,
                        'state_version' => -1,
                        'is_banned' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            $states = $serverIds === []
                ? collect()
                : DB::table('minecraft_server_ban_states')
                    ->whereIn('server_id', $serverIds)
                    ->whereIn('banned_uuid', $bannedUuids)
                    ->orderBy('server_id')
                    ->orderBy('banned_uuid')
                    ->lockForUpdate()
                    ->get();

            $result = $operation();
            $isBannedByUuid = [];

            foreach ($bannedUuids as $bannedUuid) {
                $player = MinecraftPlayer::whereUuid(new MinecraftUUID($bannedUuid))->first();
                $isBannedByUuid[$bannedUuid] = $player !== null
                    && GamePlayerBan::whereBannedPlayer($player)->active()->exists();
            }

            foreach ($states as $state) {
                $stateVersion = $this->nextAdminStateVersion((int) $state->state_version, $now);

                DB::table('minecraft_server_ban_states')
                    ->where('server_id', $state->server_id)
                    ->where('banned_uuid', $state->banned_uuid)
                    ->update([
                        'state_version' => $stateVersion,
                        'is_banned' => $isBannedByUuid[$state->banned_uuid],
                        'payload_hash' => null,
                        'response_body' => null,
                        'updated_at' => $now,
                    ]);
            }

            return $result;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  Closure(): array<string, mixed>  $operation
     * @return array<string, mixed>
     */
    public function apply(
        int $serverId,
        string $bannedUuid,
        int $stateVersion,
        bool $isBanned,
        string $eventType,
        array $payload,
        bool $versioned,
        Closure $operation,
    ): array {
        return DB::transaction(function () use (
            $serverId,
            $bannedUuid,
            $stateVersion,
            $isBanned,
            $eventType,
            $payload,
            $versioned,
            $operation,
        ): array {
            $payloadHash = $this->payloadHash($eventType, $payload);

            DB::table('minecraft_server_ban_states')->insertOrIgnore([
                'server_id' => $serverId,
                'banned_uuid' => strtolower($bannedUuid),
                'state_version' => -1,
                'is_banned' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $state = DB::table('minecraft_server_ban_states')
                ->where('server_id', $serverId)
                ->where('banned_uuid', strtolower($bannedUuid))
                ->lockForUpdate()
                ->first();

            if ($state === null) {
                throw new UnavailableException('Could not reserve the ban state for processing.');
            }

            if (! $versioned) {
                return $this->applyUnversioned($serverId, $bannedUuid, $isBanned, $operation);
            }

            if ($stateVersion < $state->state_version) {
                return [
                    'status' => PlayerBanEventStatus::STALE->value,
                    'state_version' => (int) $state->state_version,
                    'is_banned' => (bool) $state->is_banned,
                ];
            }

            if ($stateVersion === (int) $state->state_version) {
                if ($state->payload_hash === null || ! hash_equals($state->payload_hash, $payloadHash)) {
                    throw new ConflictException('The ban state version was already used with a different payload.');
                }

                if ($state->response_body === null) {
                    throw new UnavailableException('The original ban state result is not available.');
                }

                return json_decode($state->response_body, true, flags: JSON_THROW_ON_ERROR);
            }

            $result = $operation();
            $response = [
                'status' => PlayerBanEventStatus::APPLIED->value,
                'state_version' => $stateVersion,
                ...($isBanned ? ['ban' => $result] : []),
            ];

            DB::table('minecraft_server_ban_states')
                ->where('server_id', $serverId)
                ->where('banned_uuid', strtolower($bannedUuid))
                ->update([
                    'state_version' => $stateVersion,
                    'is_banned' => $isBanned,
                    'payload_hash' => $payloadHash,
                    'response_body' => json_encode(
                        $response,
                        JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES,
                    ),
                    'updated_at' => now(),
                ]);

            return $response;
        });
    }

    /**
     * Apply an event from a server that does not send state versions. It has no place in the version
     * order, so it neither claims a version nor is rejected as stale by one; only the ban flag is kept.
     *
     * @param  Closure(): array<string, mixed>  $operation
     * @return array<string, mixed>
     */
    private function applyUnversioned(int $serverId, string $bannedUuid, bool $isBanned, Closure $operation): array
    {
        $result = $operation();

        DB::table('minecraft_server_ban_states')
            ->where('server_id', $serverId)
            ->where('banned_uuid', strtolower($bannedUuid))
            ->update([
                'is_banned' => $isBanned,
                'updated_at' => now(),
            ]);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function payloadHash(string $eventType, array $payload): string
    {
        return hash('sha256', json_encode(
            [
                'event_type' => $eventType,
                'payload' => $this->sortKeysRecursively($payload),
            ],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES,
        ));
    }

    /**
     * PCBridge versions use an even timestamp value; web mutations use the next odd value.
     */
    private function nextAdminStateVersion(int $currentVersion, Carbon $now): int
    {
        $epochMicroseconds = ((int) $now->format('U') * 1_000_000) + (int) $now->format('u');
        $nextVersion = max(($epochMicroseconds * 2) + 1, $currentVersion + 1);

        return $nextVersion % 2 === 0 ? $nextVersion + 1 : $nextVersion;
    }

    /**
     * @param  array<mixed>  $value
     * @return array<mixed>
     */
    private function sortKeysRecursively(array $value): array
    {
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = $this->sortKeysRecursively($item);
            }
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}
