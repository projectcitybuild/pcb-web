<?php

namespace App\Domains\Milestones\UseCases;

use App\Models\AccountMilestone;
use App\Models\Milestone;
use Illuminate\Support\Collection;

/**
 * Records every milestone that accounts have reached since the last run. Recorded milestones are permanent, so an
 * account keeps one even if it no longer meets the threshold.
 */
final class RecordReachedMilestones
{
    private const INSERT_CHUNK_SIZE = 1000;

    /**
     * @return int How many milestones were newly recorded
     */
    public function execute(): int
    {
        return Milestone::all()->sum($this->record(...));
    }

    private function record(Milestone $milestone): int
    {
        $now = now();

        // Reads before it writes, because an INSERT ... SELECT would lock the player rows that servers are updating
        return $milestone->type->criteria()
            ->accountsThatReached($milestone->threshold)
            ->whereDoesntHave('milestones', fn ($query) => $query->whereBelongsTo($milestone))
            ->toBase()
            ->get()
            ->map(fn (object $account): array => [
                'account_id' => $account->id,
                'milestone_id' => $milestone->id,
                'reached_at' => $account->milestone_reached_at ?? $now,
            ])
            ->chunk(self::INSERT_CHUNK_SIZE)
            // Ignores rows that another run added, and accounts or milestones that were deleted in the meantime
            ->sum(fn (Collection $rows): int => AccountMilestone::query()->insertOrIgnore($rows->values()->all()));
    }
}
