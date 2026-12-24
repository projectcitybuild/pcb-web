<?php

namespace App\Domains\Milestones\Criteria;

use App\Models\Account;
use Illuminate\Database\Eloquent\Builder;

/**
 * The threshold is a number of years since the account was created.
 */
final class AccountAgeCriteria implements MilestoneCriteria
{
    public function accountsThatReached(int $threshold): Builder
    {
        return Account::query()
            ->select('accounts.id')
            ->whereNull('accounts.deleted_at')
            ->selectRaw('DATE_ADD(accounts.created_at, INTERVAL ? YEAR) AS milestone_reached_at', [$threshold])
            ->whereRaw('DATE_ADD(accounts.created_at, INTERVAL ? YEAR) <= ?', [$threshold, now()]);
    }
}
