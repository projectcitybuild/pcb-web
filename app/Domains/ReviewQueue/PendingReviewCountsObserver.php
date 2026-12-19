<?php

namespace App\Domains\ReviewQueue;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Busts the cached review counts when a counted model is created, deleted,
 * or has an attribute changed that decides whether it is counted.
 */
final class PendingReviewCountsObserver
{
    public function __construct(
        private readonly PendingReviewCounts $counts,
    ) {}

    public function saved(Model $model): void
    {
        if ($model->wasRecentlyCreated || $model->wasChanged(['status', 'visibility'])) {
            $this->forgetAfterCommit();
        }
    }

    public function deleted(Model $model): void
    {
        $this->forgetAfterCommit();
    }

    /**
     * Forgetting inside an open transaction would let a concurrent request
     * re-cache the pre-commit value, so wait for the commit.
     */
    private function forgetAfterCommit(): void
    {
        DB::afterCommit(fn () => $this->counts->forget());
    }
}
