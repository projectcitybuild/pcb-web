<?php

namespace App\Domains\Entitlements\Sources;

use App\Domains\Entitlements\Data\ActivePerk;
use App\Domains\Perks\Data\PerkStacking;
use App\Models\Account;
use App\Models\PerkGrant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Combines the account's perk grants into the perks it has right now.
 */
final class PerkGrants
{
    /**
     * A timed grant keeps applying for this long after it expires, in case a renewal payment is slightly delayed.
     */
    public const int GRACE_HOURS = 12;

    /**
     * @return list<ActivePerk>
     */
    public function for(Account $account): array
    {
        $now = now();

        return PerkGrant::with(['perk.permissions', 'perk.cosmetics'])
            ->where('account_id', $account->id)
            ->whereNull('revoked_at')
            ->where(fn (Builder $query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', $now->copy()->subHours(self::GRACE_HOURS)))
            ->orderBy('id')
            ->get()
            ->groupBy('perk_id')
            ->map(fn (Collection $grants): ?ActivePerk => $this->combine($grants, $now))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, PerkGrant>  $grants  Grants of one perk that have not ended, including future ones
     */
    private function combine(Collection $grants, Carbon $now): ?ActivePerk
    {
        $startedGrants = $grants->filter(fn (PerkGrant $grant): bool => $grant->starts_at->lte($now));
        if ($startedGrants->isEmpty()) {
            return null;
        }

        $perk = $startedGrants->first()->perk;
        $isPermanent = $startedGrants->contains(fn (PerkGrant $grant): bool => $grant->expires_at === null);

        return new ActivePerk(
            perk: $perk,
            // A renewal overlaps the grant before it during the grace period, which must not count twice
            quantity: $perk->stacking === PerkStacking::STACK ? $startedGrants->sum('quantity') : 1,
            // A future grant starts when the current one ends, so the perk continues until the last one
            endsAt: $isPermanent ? null : $grants->max('expires_at')->copy()->addHours(self::GRACE_HOURS),
        );
    }
}
