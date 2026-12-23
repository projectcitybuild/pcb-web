<?php

namespace App\Domains\Perks\UseCases;

use App\Domains\Entitlements\Events\EntitlementsChanged;
use App\Domains\Perks\Data\PerkStacking;
use App\Models\Account;
use App\Models\PerkGrant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class RevokePerk
{
    /**
     * Ends the grant now. Does nothing if it was already revoked.
     */
    public function execute(PerkGrant $grant, string $reason): void
    {
        DB::transaction(function () use ($grant, $reason): void {
            // Serialises changes to the account's grants. Must run before any non-locking read in this transaction
            // (see MySQL REPEATABLE READ).
            Account::whereKey($grant->account_id)->lockForUpdate()->firstOrFail();

            // Locking reads are needed because a caller's transaction may have fixed the snapshot before the lock above
            $latest = PerkGrant::whereKey($grant->id)->lockForUpdate()->firstOrFail();
            $grant->setRawAttributes($latest->getAttributes(), sync: true);
            if ($grant->revoked_at !== null) {
                return;
            }

            $now = now()->startOfSecond();
            $grant->update([
                'revoked_at' => $now,
                'revoke_reason' => $reason,
            ]);

            if ($grant->perk->stacking === PerkStacking::EXTEND && $grant->expires_at?->gt($now)) {
                $this->moveLaterGrantsForward($grant, $now);
            }

            EntitlementsChanged::dispatch($grant->account_id);
        });
    }

    /**
     * Closes the gap left by the revoked grant. Each later grant keeps its full duration.
     */
    private function moveLaterGrantsForward(PerkGrant $revokedGrant, Carbon $now): void
    {
        $laterGrants = PerkGrant::where('account_id', $revokedGrant->account_id)
            ->where('perk_id', $revokedGrant->perk_id)
            ->whereNull('revoked_at')
            ->whereNotNull('expires_at')
            ->where('starts_at', '>=', $revokedGrant->expires_at)
            ->orderBy('starts_at')
            ->lockForUpdate()
            ->get();

        $nextStart = $revokedGrant->starts_at->max($now);
        foreach ($laterGrants as $grant) {
            $seconds = (int) $grant->starts_at->diffInSeconds($grant->expires_at);
            $grant->update([
                'starts_at' => $nextStart,
                'expires_at' => $nextStart->copy()->addSeconds($seconds),
            ]);
            $nextStart = $grant->expires_at;
        }
    }
}
