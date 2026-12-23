<?php

namespace App\Domains\Entitlements\Sources;

use App\Domains\Entitlements\Data\GrantedRole;
use App\Models\Account;
use App\Models\DonationPerk;

/**
 * Grants the role of each donation tier the account has an active perk for.
 *
 * Donation tiers will be removed eventually. This is the only place that turns them into entitlements, so it can
 * be deleted along with them.
 */
final class DonationTierRoles
{
    /**
     * @return list<GrantedRole>
     */
    public function for(Account $account): array
    {
        $account->loadMissing('donationPerks.donationTier.role');

        return $account->donationPerks
            ->filter(fn (DonationPerk $perk): bool => $perk->isActive())
            ->filter(fn (DonationPerk $perk): bool => $perk->donationTier?->role !== null)
            ->map(fn (DonationPerk $perk): GrantedRole => new GrantedRole(
                role: $perk->donationTier->role,
                expiresAt: $perk->expires_at,
            ))
            ->values()
            ->all();
    }
}
