<?php

namespace App\Domains\MinecraftItemContentModeration\Jobs;

use App\Core\Data\JobQueue;
use App\Domains\MinecraftItemContentModeration\Data\ItemContentScanStatus;
use App\Domains\SecurityAlerts\Data\SecurityAlertSeverity;
use App\Domains\SecurityAlerts\Data\SecurityAlertStatus;
use App\Models\ItemContentVersion;
use App\Models\SecurityAlert;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class PruneExpiredItemContentData implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    private const BATCH_SIZE = 250;

    public function __construct()
    {
        $this->onQueue(JobQueue::MAINTENANCE->value);
    }

    public function handle(): void
    {
        $now = now();

        $this->expireContentBodies($now);
        $this->expireAuditMetadata($now);
    }

    private function expireContentBodies(Carbon $now): void
    {
        $cleanCutoff = $now->copy()->subDays(max(
            0,
            (int) config('item_content_moderation.retention.clean_content_days', 14),
        ));
        $flaggedCutoff = $now->copy()->subDays(max(
            0,
            (int) config('item_content_moderation.retention.flagged_content_days', 180),
        ));

        // Rows held by an unresolved alert are skipped, so batches page past them by ID. Otherwise a full batch of held
        // rows would be selected on every run and nothing after them would ever be pruned.
        $afterId = null;
        do {
            $batchSize = DB::transaction(function () use ($now, $cleanCutoff, $flaggedCutoff, &$afterId): int {
                $versions = ItemContentVersion::query()
                    ->whereNotNull('content')
                    ->where(function ($query) use ($cleanCutoff, $flaggedCutoff): void {
                        $query->where(function ($cleanQuery) use ($cleanCutoff): void {
                            $cleanQuery
                                ->where('scan_status', ItemContentScanStatus::CLEAN->value)
                                ->where('last_seen_at', '<=', $cleanCutoff);
                        })->orWhere(function ($flaggedQuery) use ($flaggedCutoff): void {
                            $flaggedQuery
                                ->where('scan_status', ItemContentScanStatus::FLAGGED->value)
                                ->where('last_seen_at', '<=', $flaggedCutoff);
                        });
                    })
                    ->when($afterId !== null, fn ($query) => $query->where('id', '>', $afterId))
                    ->orderBy('id')
                    ->limit(self::BATCH_SIZE)
                    ->lockForUpdate()
                    ->get();
                $afterId = $versions->last()?->id;

                foreach ($versions as $version) {
                    if ($this->hasUnresolvedHighSeverityAlert($version)) {
                        continue;
                    }

                    $version->forceFill([
                        'content' => null,
                        'content_fields' => null,
                        'body_expired_at' => $now,
                        'content_expires_at' => $version->last_seen_at->addDays(max(
                            0,
                            (int) config(
                                $version->scan_status === ItemContentScanStatus::FLAGGED
                                    ? 'item_content_moderation.retention.flagged_content_days'
                                    : 'item_content_moderation.retention.clean_content_days',
                                $version->scan_status === ItemContentScanStatus::FLAGGED ? 180 : 14,
                            ),
                        )),
                    ])->save();
                }

                return $versions->count();
            });
        } while ($batchSize === self::BATCH_SIZE);
    }

    private function expireAuditMetadata(Carbon $now): void
    {
        $cleanCutoff = $now->copy()->subDays(max(
            0,
            (int) config('item_content_moderation.retention.clean_audit_event_days', 90),
        ));
        $flaggedCutoff = $now->copy()->subDays(max(
            0,
            (int) config('item_content_moderation.retention.flagged_audit_event_days', 180),
        ));

        $afterId = null;
        do {
            $batchSize = DB::transaction(function () use ($cleanCutoff, $flaggedCutoff, &$afterId): int {
                $audits = DB::table('minecraft_item_content_audits as audits')
                    ->join('minecraft_item_content_versions as versions', 'versions.id', '=', 'audits.content_version_id')
                    ->where(function ($query) use ($cleanCutoff, $flaggedCutoff): void {
                        $query->where(function ($cleanQuery) use ($cleanCutoff): void {
                            $cleanQuery
                                ->where('versions.scan_status', ItemContentScanStatus::CLEAN->value)
                                ->where('audits.created_at', '<=', $cleanCutoff);
                        })->orWhere(function ($flaggedQuery) use ($flaggedCutoff): void {
                            $flaggedQuery
                                ->where('versions.scan_status', ItemContentScanStatus::FLAGGED->value)
                                ->where('audits.created_at', '<=', $flaggedCutoff);
                        });
                    })
                    ->select([
                        'audits.id',
                        'audits.content_version_id',
                        'versions.server_id',
                        'versions.severity',
                    ])
                    ->when($afterId !== null, fn ($query) => $query->where('audits.id', '>', $afterId))
                    ->orderBy('audits.id')
                    ->limit(self::BATCH_SIZE)
                    ->lockForUpdate()
                    ->get();
                $afterId = $audits->last()?->id;

                if ($audits->isEmpty()) {
                    return 0;
                }

                $versions = ItemContentVersion::query()
                    ->whereIn('id', $audits->pluck('content_version_id')->unique())
                    ->get()
                    ->keyBy('id');
                $unresolvedByVersion = [];
                $eligibleIds = [];

                foreach ($audits as $audit) {
                    $version = $versions->get($audit->content_version_id);
                    if ($version === null) {
                        continue;
                    }

                    $unresolvedByVersion[$version->id] ??= $this->hasUnresolvedHighSeverityAlert($version);
                    if (! $unresolvedByVersion[$version->id]) {
                        $eligibleIds[] = $audit->id;
                    }
                }

                if ($eligibleIds !== []) {
                    DB::table('minecraft_item_content_audits')->whereIn('id', $eligibleIds)->delete();
                }

                return $audits->count();
            });
        } while ($batchSize === self::BATCH_SIZE);
    }

    private function hasUnresolvedHighSeverityAlert(ItemContentVersion $version): bool
    {
        if (! in_array($version->severity, [
            SecurityAlertSeverity::HIGH,
            SecurityAlertSeverity::CRITICAL,
        ], true)) {
            return false;
        }

        $alertIds = DB::table('minecraft_item_content_audits')
            ->where('content_version_id', $version->id)
            ->whereNotNull('security_alert_id')
            ->select('security_alert_id');

        $linkedAlerts = SecurityAlert::query()->whereIn('id', $alertIds);
        if (! $linkedAlerts->exists()) {
            return true;
        }

        return SecurityAlert::query()
            ->whereIn('id', $alertIds)
            ->whereIn('status', [
                SecurityAlertStatus::OPEN->value,
                SecurityAlertStatus::INVESTIGATING->value,
            ])
            ->exists();
    }
}
