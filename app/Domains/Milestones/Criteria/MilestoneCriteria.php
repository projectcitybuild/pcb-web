<?php

namespace App\Domains\Milestones\Criteria;

use App\Models\Account;
use Illuminate\Database\Eloquent\Builder;

/**
 * Decides which accounts have reached a milestone.
 */
interface MilestoneCriteria
{
    /**
     * Accounts that have reached the threshold. The query may also select a `milestone_reached_at` time, if the exact
     * time is known.
     *
     * @return Builder<Account>
     */
    public function accountsThatReached(int $threshold): Builder;
}
