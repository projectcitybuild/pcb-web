<?php

namespace App\Domains\Perks\UseCases;

use App\Domains\Entitlements\Events\EntitlementsChanged;
use App\Domains\Perks\Data\PerkGrantSource;
use App\Domains\Perks\Data\PerkStacking;
use App\Models\Account;
use App\Models\Perk;
use App\Models\PerkGrant;
use App\Models\ShopPurchase;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class GrantPerk
{
    /**
     * Grants the perk to the account. A purchase grants each perk once, so repeating the call for the same purchase
     * returns the existing grant.
     *
     * @param  int|null  $months  How long the grant lasts, or null if it is permanent
     * @param  int  $quantity  Number of units granted. Only a stackable perk can have more than one
     */
    public function execute(
        Account $account,
        Perk $perk,
        PerkGrantSource $source,
        ?int $months,
        int $quantity = 1,
        ?ShopPurchase $purchase = null,
    ): PerkGrant {
        $this->assertValid($perk, $source, $months, $quantity, $purchase);

        return DB::transaction(function () use ($account, $perk, $source, $months, $quantity, $purchase): PerkGrant {
            // Serialises grants per account, so that concurrent grants cannot start from the same expiry.
            // Must run before any non-locking read in this transaction (see MySQL REPEATABLE READ).
            Account::whereKey($account->id)->lockForUpdate()->firstOrFail();

            if ($purchase !== null) {
                $existingGrant = PerkGrant::where('shop_purchase_id', $purchase->id)
                    ->where('perk_id', $perk->id)
                    ->first();

                if ($existingGrant !== null) {
                    return $existingGrant;
                }
            }

            $startsAt = $this->startsAt($account, $perk, $months);

            $grant = PerkGrant::create([
                'account_id' => $account->id,
                'perk_id' => $perk->id,
                'source' => $source,
                'shop_purchase_id' => $purchase?->id,
                'quantity' => $quantity,
                'starts_at' => $startsAt,
                'expires_at' => $months === null ? null : $startsAt->copy()->addMonths($months),
            ]);

            EntitlementsChanged::dispatch($account->id);

            return $grant;
        });
    }

    private function assertValid(
        Perk $perk,
        PerkGrantSource $source,
        ?int $months,
        int $quantity,
        ?ShopPurchase $purchase,
    ): void {
        if ($months !== null && $months <= 0) {
            throw new InvalidArgumentException('A grant must last at least 1 month');
        }
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Quantity must be at least 1');
        }
        if ($quantity > 1 && $perk->stacking !== PerkStacking::STACK) {
            throw new InvalidArgumentException('Only a stackable perk can be granted more than once at a time');
        }
        if (($source === PerkGrantSource::PURCHASE) !== ($purchase !== null)) {
            throw new InvalidArgumentException('A purchase must be given if, and only if, it is the source of the grant');
        }
    }

    /**
     * A timed grant of an extending perk starts when the account's last timed grant of it ends, so that the account
     * gets the full duration of both. Every other grant starts now.
     */
    private function startsAt(Account $account, Perk $perk, ?int $months): CarbonInterface
    {
        $now = now()->startOfSecond();
        if ($months === null || $perk->stacking !== PerkStacking::EXTEND) {
            return $now;
        }

        $lastGrant = PerkGrant::where('account_id', $account->id)
            ->where('perk_id', $perk->id)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', $now)
            ->orderByDesc('expires_at')
            ->first();

        return $lastGrant?->expires_at->copy() ?? $now;
    }
}
