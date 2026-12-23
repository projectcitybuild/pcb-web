<?php

namespace App\Domains\Perks\Jobs;

use App\Core\Data\JobQueue;
use App\Domains\Entitlements\Events\EntitlementsChanged;
use App\Domains\Entitlements\Sources\PerkGrants;
use App\Models\PerkGrant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Applies a changed perk to every account that has it.
 */
final class SyncPerkHoldersJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $perkId,
    ) {
        $this->onQueue(JobQueue::BULK->value);
    }

    public function handle(): void
    {
        PerkGrant::where('perk_id', $this->perkId)
            ->whereNull('revoked_at')
            ->where(fn (Builder $query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()->subHours(PerkGrants::GRACE_HOURS)))
            ->distinct()
            ->pluck('account_id')
            ->each(fn (int $accountId) => EntitlementsChanged::dispatch($accountId));
    }
}
