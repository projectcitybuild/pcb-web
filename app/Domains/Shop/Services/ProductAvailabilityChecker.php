<?php

namespace App\Domains\Shop\Services;

use App\Domains\Perks\Data\PerkStacking;
use App\Domains\Shop\Data\ProductAvailability;
use App\Models\Account;
use App\Models\Perk;
use App\Models\PerkGrant;
use App\Models\ProductPerk;
use App\Models\StripeProduct;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Stops an account from paying for something it would not benefit from.
 */
final class ProductAvailabilityChecker
{
    /**
     * @param  EloquentCollection<int, StripeProduct>  $products
     * @return array<int, ProductAvailability> Keyed by product ID
     */
    public function forProducts(Account $account, EloquentCollection $products): array
    {
        $products->loadMissing('perks.perk');

        $grants = PerkGrant::where('account_id', $account->id)
            ->whereIn('perk_id', $products->flatMap->perks->pluck('perk_id')->unique())
            ->whereNull('revoked_at')
            ->where(fn (Builder $query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()))
            ->get()
            ->groupBy('perk_id');

        return $products
            ->mapWithKeys(fn (StripeProduct $product): array => [
                $product->id => $this->forProduct($product, $grants),
            ])
            ->all();
    }

    /**
     * A bundle is unavailable if any one of its perks is, so that nobody pays for part of it twice.
     *
     * @param  Collection<int|string, EloquentCollection<int, PerkGrant>>  $grants  The account's current grants, keyed by perk ID
     */
    private function forProduct(StripeProduct $product, Collection $grants): ProductAvailability
    {
        return $product->perks
            ->map(fn (ProductPerk $productPerk): ProductAvailability => $this->forPerk(
                $productPerk->perk,
                $grants->get($productPerk->perk_id, collect()),
            ))
            ->first(
                fn (ProductAvailability $availability): bool => $availability !== ProductAvailability::AVAILABLE,
                ProductAvailability::AVAILABLE,
            );
    }

    /**
     * @param  Collection<int, PerkGrant>  $grants  The account's current grants of the perk
     */
    private function forPerk(Perk $perk, Collection $grants): ProductAvailability
    {
        if ($perk->stacking === PerkStacking::STACK) {
            return $perk->max_quantity !== null && $grants->sum('quantity') >= $perk->max_quantity
                ? ProductAvailability::LIMIT_REACHED
                : ProductAvailability::AVAILABLE;
        }

        // More time can be added to a timed grant, but not to a permanent one
        return $grants->contains(fn (PerkGrant $grant): bool => $grant->expires_at === null)
            ? ProductAvailability::ALREADY_OWNED
            : ProductAvailability::AVAILABLE;
    }
}
