<?php

namespace App\Domains\MinecraftItemContentModeration\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class ItemContentModerationMonitor
{
    /**
     * @return array<string, int>
     */
    public function monitor(): array
    {
        $pendingThreshold = max(
            1,
            (int) config('item_content_moderation.outbox.pending_alert_minutes', 10),
        );
        $queueStartTimeout = max(
            1,
            (int) config('item_content_moderation.outbox.queue_start_timeout_minutes', 5),
        );
        $repeatedFailureThreshold = max(
            1,
            (int) config('item_content_moderation.outbox.repeated_failure_attempts', 3),
        );

        $pendingOld = DB::table('minecraft_item_content_moderation_outbox')
            ->where('status', 'pending')
            ->where('created_at', '<=', now()->subMinutes($pendingThreshold))
            ->count();

        $dispatchedNotStarted = DB::table('minecraft_item_content_moderation_outbox')
            ->where('status', 'dispatched')
            ->whereNotNull('dispatched_at')
            ->where('dispatched_at', '<=', now()->subMinutes($queueStartTimeout))
            ->count();

        $repeatedFailures = DB::table('minecraft_item_content_moderation_outbox')
            ->whereIn('status', ['pending', 'dispatching', 'dispatched', 'processing', 'failed'])
            ->where('attempt_count', '>=', $repeatedFailureThreshold)
            ->count();

        $failed = DB::table('minecraft_item_content_moderation_outbox')
            ->where('status', 'failed')
            ->count();

        $openAiRateLimits = DB::table('minecraft_item_content_moderation_outbox')
            ->where('last_error', 'like', '%OpenAI HTTP 429%')
            ->count();

        $openAiTimeouts = DB::table('minecraft_item_content_moderation_outbox')
            ->where('last_error', 'like', '%OpenAI timeout%')
            ->count();

        $metrics = [
            'Pending scans older than threshold' => $pendingOld,
            'Dispatched scans not started before timeout' => $dispatchedNotStarted,
            'Repeated moderation failures' => $repeatedFailures,
            'Outbox entries over retry limit' => $failed,
            'OpenAI rate-limit errors' => $openAiRateLimits,
            'OpenAI timeout errors' => $openAiTimeouts,
        ];

        if (array_sum($metrics) > 0) {
            Log::warning('Item content moderation monitoring found outstanding work or failures.', $metrics);
        }

        return $metrics;
    }
}
