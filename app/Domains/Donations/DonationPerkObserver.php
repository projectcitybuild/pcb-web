<?php

namespace App\Domains\Donations;

use App\Domains\Entitlements\Events\EntitlementsChanged;
use App\Models\DonationPerk;

final class DonationPerkObserver
{
    public function created(DonationPerk $donationPerk): void
    {
        EntitlementsChanged::dispatch((int) $donationPerk->account_id);
    }

    public function updated(DonationPerk $donationPerk): void
    {
        $previousAccountId = (int) $donationPerk->getOriginal('account_id');
        $accountId = (int) $donationPerk->account_id;

        if ($previousAccountId !== $accountId) {
            EntitlementsChanged::dispatch($previousAccountId);
        }

        EntitlementsChanged::dispatch($accountId);
    }

    public function deleted(DonationPerk $donationPerk): void
    {
        EntitlementsChanged::dispatch((int) $donationPerk->account_id);
    }
}
