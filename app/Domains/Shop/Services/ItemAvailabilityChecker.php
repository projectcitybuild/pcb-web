<?php

namespace App\Domains\Shop\Services;

use App\Domains\Perks\Data\PerkStacking;
use App\Domains\Shop\Data\ItemAvailability;
use App\Models\Account;
use App\Models\Perk;
use App\Models\PerkGrant;
use App\Models\ShopItem;
use App\Models\ShopItemPerk;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Stops an account from paying for something it would not benefit from.
 */
final class ItemAvailabilityChecker
{
    /**
     * @param  EloquentCollection<int, ShopItem>  $items
     * @return array<int, ItemAvailability> Keyed by item ID
     */
    public function forItems(Account $account, EloquentCollection $items): array
    {
        $items->loadMissing('perks.perk');

        $grants = PerkGrant::where('account_id', $account->id)
            ->whereIn('perk_id', $items->flatMap->perks->pluck('perk_id')->unique())
            ->whereNull('revoked_at')
            ->where(fn (Builder $query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()))
            ->get()
            ->groupBy('perk_id');

        return $items
            ->mapWithKeys(fn (ShopItem $item): array => [
                $item->id => $this->forItem($item, $grants),
            ])
            ->all();
    }

    /**
     * A bundle is unavailable if any one of its perks is, so that nobody pays for part of it twice.
     *
     * @param  Collection<int|string, EloquentCollection<int, PerkGrant>>  $grants  The account's current grants, keyed by perk ID
     */
    private function forItem(ShopItem $item, Collection $grants): ItemAvailability
    {
        return $item->perks
            ->map(fn (ShopItemPerk $itemPerk): ItemAvailability => $this->forPerk(
                $itemPerk->perk,
                $grants->get($itemPerk->perk_id, collect()),
            ))
            ->first(
                fn (ItemAvailability $availability): bool => $availability !== ItemAvailability::AVAILABLE,
                ItemAvailability::AVAILABLE,
            );
    }

    /**
     * @param  Collection<int, PerkGrant>  $grants  The account's current grants of the perk
     */
    private function forPerk(Perk $perk, Collection $grants): ItemAvailability
    {
        if ($perk->stacking === PerkStacking::STACK) {
            return $perk->max_quantity !== null && $grants->sum('quantity') >= $perk->max_quantity
                ? ItemAvailability::LIMIT_REACHED
                : ItemAvailability::AVAILABLE;
        }

        // More time can be added to a timed grant, but not to a permanent one
        return $grants->contains(fn (PerkGrant $grant): bool => $grant->expires_at === null)
            ? ItemAvailability::ALREADY_OWNED
            : ItemAvailability::AVAILABLE;
    }
}
