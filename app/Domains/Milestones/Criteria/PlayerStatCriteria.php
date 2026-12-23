<?php

namespace App\Domains\Milestones\Criteria;

use App\Models\Account;
use App\Models\MinecraftPlayer;
use Illuminate\Database\Eloquent\Builder;

/**
 * The threshold is a player stat, added up across every player that is linked to the account.
 */
final readonly class PlayerStatCriteria implements MilestoneCriteria
{
    /**
     * @param  literal-string  $stat  Column of the players table, or an SQL expression that uses its columns
     * @param  int  $amountPerUnit  How much of the stat makes up one unit of the threshold
     */
    public function __construct(
        private string $stat,
        private int $amountPerUnit = 1,
    ) {}

    public function accountsThatReached(int $threshold): Builder
    {
        return Account::query()
            ->select('accounts.id')
            ->whereIn('accounts.id', MinecraftPlayer::query()
                ->select('account_id')
                ->whereNotNull('account_id')
                ->groupBy('account_id')
                ->havingRaw("SUM({$this->stat}) >= ?", [$threshold * $this->amountPerUnit]));
    }
}
