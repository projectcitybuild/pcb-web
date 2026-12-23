<?php

namespace App\Domains\MinecraftItemContentModeration\Services;

use App\Domains\MinecraftItemContentModeration\Data\ItemContentScanStatus;
use App\Domains\MinecraftItemContentModeration\Data\ItemContentType;
use App\Models\ItemContentAudit;
use App\Models\ItemContentVersion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Stores an occurrence of player-written content and queues it for moderation. Identical content shares one
 * content version, so it is scanned once, and the scan runs later from the moderation outbox.
 */
final class ItemContentAuditRecorder
{
    /**
     * @param  int|null  $serverId  The server the content was written on, or null for content not tied to a server.
     * @param  array<string, string>  $textFields  The text to scan, keyed by field path.
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        ?int $serverId,
        string $eventId,
        CarbonImmutable $occurredAt,
        string $playerUuid,
        ?string $playerName,
        ItemContentType $contentType,
        string $content,
        array $textFields,
        array $metadata,
    ): ItemContentAudit {
        ksort($textFields, SORT_STRING);
        $contentHash = hash(
            'sha256',
            json_encode($textFields, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );

        return DB::transaction(function () use (
            $serverId,
            $eventId,
            $occurredAt,
            $playerUuid,
            $playerName,
            $contentType,
            $content,
            $textFields,
            $metadata,
            $contentHash,
        ): ItemContentAudit {
            $receivedAt = CarbonImmutable::now();
            $version = $this->lockContentVersion($serverId, $contentHash, $contentType, $content, $textFields, $receivedAt);

            $version->forceFill([
                'content' => $version->content ?? $content,
                'content_fields' => $version->content_fields ?? $textFields,
                'last_seen_at' => $receivedAt,
                'occurrence_count' => $version->occurrence_count + 1,
                'content_expires_at' => $this->contentExpiry($version->scan_status, $receivedAt),
                'body_expired_at' => null,
            ])->save();

            $auditId = (string) Str::uuid();
            $audit = ItemContentAudit::query()->create([
                'id' => $auditId,
                'server_id' => $serverId,
                'event_id' => $eventId,
                'occurred_at' => $occurredAt,
                'player_uuid' => $playerUuid,
                'player_name' => $playerName,
                'content_version_id' => $version->id,
                'object_type' => $contentType->value,
                'metadata' => $metadata,
            ]);

            DB::table('minecraft_item_content_audits')
                ->where('id', $auditId)
                ->update(['moderation_status' => ItemContentScanStatus::PENDING->value]);

            DB::table('minecraft_item_content_moderation_outbox')->insert([
                'audit_id' => $auditId,
                'status' => 'pending',
                'attempt_count' => 0,
                'next_attempt_at' => $receivedAt,
                'created_at' => $receivedAt,
                'updated_at' => $receivedAt,
            ]);

            return $audit;
        });
    }

    /**
     * Finds or creates the content version of this content and locks it. Content of a server is made unique by
     * the database. Content without a server is not, because a unique index allows any number of null servers, so
     * two identical concurrent first occurrences can each create a version and are then scanned separately.
     *
     * @param  array<string, string>  $textFields
     */
    private function lockContentVersion(
        ?int $serverId,
        string $contentHash,
        ItemContentType $contentType,
        string $content,
        array $textFields,
        CarbonImmutable $receivedAt,
    ): ItemContentVersion {
        $query = fn () => ItemContentVersion::query()
            ->when(
                $serverId === null,
                fn ($query) => $query->whereNull('server_id'),
                fn ($query) => $query->where('server_id', $serverId),
            )
            ->where('content_hash', $contentHash)
            ->where('content_type', $contentType->value)
            ->orderBy('created_at')
            ->lockForUpdate();

        if ($serverId === null) {
            $version = $query()->first();
            if ($version !== null) {
                return $version;
            }
        }

        $newVersion = [
            'id' => (string) Str::uuid(),
            'server_id' => $serverId,
            'content_hash' => $contentHash,
            'content_type' => $contentType->value,
            'content' => $content,
            'content_fields' => json_encode(
                $textFields,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            ),
            'created_at' => $receivedAt,
            'last_seen_at' => $receivedAt,
            'occurrence_count' => 0,
            'scan_status' => ItemContentScanStatus::PENDING->value,
            'findings' => '[]',
            'severity' => null,
            'content_expires_at' => null,
            'body_expired_at' => null,
            'updated_at' => $receivedAt,
        ];

        if ($serverId === null) {
            DB::table('minecraft_item_content_versions')->insert($newVersion);
        } else {
            DB::table('minecraft_item_content_versions')->insertOrIgnore($newVersion);
        }

        return $query()->firstOrFail();
    }

    private function contentExpiry(ItemContentScanStatus $status, CarbonImmutable $lastSeenAt): ?CarbonImmutable
    {
        $retentionKey = match ($status) {
            ItemContentScanStatus::CLEAN => 'clean_content_days',
            ItemContentScanStatus::FLAGGED => 'flagged_content_days',
            default => null,
        };

        if ($retentionKey === null) {
            return null;
        }

        return $lastSeenAt->addDays(max(0, (int) config(
            "item_content_moderation.retention.{$retentionKey}",
            $status === ItemContentScanStatus::FLAGGED ? 180 : 14,
        )));
    }
}
