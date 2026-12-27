<?php

namespace App\Http\Controllers\Front;

use App\Domains\Cosmetics\Data\CosmeticSlot;
use App\Domains\Currency\Exceptions\InsufficientCurrencyException;
use App\Domains\MinecraftPlayers\AccountAvatarUuid;
use App\Domains\Shop\Exceptions\ItemUnavailableException;
use App\Domains\Shop\Services\ItemAvailabilityChecker;
use App\Domains\Shop\UseCases\BeginCurrencyCheckout;
use App\Domains\Shop\UseCases\BuyShopItem;
use App\Http\Controllers\WebController;
use App\Http\Routes\RoutesWebFront;
use App\Models\ShopItem;
use App\Models\StripeProduct;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Laravel\Cashier\Checkout;

final class ShopController extends WebController
{
    private const string OTHER_SECTION = 'Other perks';

    public function index(Request $request, ItemAvailabilityChecker $availabilityChecker, AccountAvatarUuid $avatars): View
    {
        $items = ShopItem::where('is_listed', true)
            ->with(['perks.perk.cosmetics' => fn (Builder $query) => $query->orderBy('sort_order'), 'perks.perk.cosmetics.publishedRevision'])
            ->orderBy('name')
            ->get();

        $account = $request->user();

        return view('front.pages.shop.shop', [
            'currencyPacks' => StripeProduct::whereForCurrency()->where('is_listed', true)->orderBy('unit_amount')->get(),
            'sections' => $this->sections($items),
            // The previews show the skin of this player
            'playerUuid' => $account === null ? null : $avatars->forAccount($account),
            'availability' => $account === null ? [] : $availabilityChecker->forItems($account, $items),
        ]);
    }

    /**
     * Groups the items by the type of their cosmetic. Items without a cosmetic come last.
     *
     * @param  Collection<int, ShopItem>  $items
     * @return Collection<string, Collection<int, ShopItem>> Keyed by the title of the section
     */
    private function sections(Collection $items): Collection
    {
        /** @var Collection<string, Collection<int, ShopItem>> $sections */
        $sections = $items->groupBy(function (ShopItem $item): string {
            $cosmetic = $item->publishedCosmetics()->first();

            return $cosmetic === null ? self::OTHER_SECTION : CosmeticSlot::fromCosmeticId($cosmetic->key)->label();
        });

        $order = array_map(fn (CosmeticSlot $slot): string => $slot->label(), CosmeticSlot::cases());

        return $sections->sortKeysUsing(fn (string $a, string $b): int => $this->position($a, $order) <=> $this->position($b, $order));
    }

    /**
     * @param  list<string>  $order
     */
    private function position(string $section, array $order): int
    {
        $position = array_search($section, $order, strict: true);

        return $position === false ? count($order) : $position;
    }

    public function success(): View
    {
        return view('front.pages.shop.shop-thanks');
    }

    /**
     * Starts a payment of real money for in-game currency.
     */
    public function checkout(Request $request, BeginCurrencyCheckout $beginCurrencyCheckout): Checkout|RedirectResponse
    {
        $account = $request->user();
        if ($account === null) {
            return redirect()->back()->withErrors(['You must be logged-in to make a purchase']);
        }

        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
        ]);

        $currencyPack = StripeProduct::whereForCurrency()
            ->where('is_listed', true)
            ->findOrFail($validated['product_id']);

        return $beginCurrencyCheckout->execute($account, $currencyPack);
    }

    /**
     * Buys an item with in-game currency.
     */
    public function buy(Request $request, BuyShopItem $buyShopItem): RedirectResponse
    {
        $account = $request->user();
        if ($account === null) {
            return redirect()->back()->withErrors(['You must be logged-in to make a purchase']);
        }

        $validated = $request->validate([
            'shop_item_id' => ['required', 'integer'],
            'price' => ['required', 'integer'],
            'idempotency_key' => ['required', 'uuid'],
        ]);

        $item = ShopItem::where('is_listed', true)->findOrFail($validated['shop_item_id']);

        try {
            $buyShopItem->execute($account, $item, (int) $validated['price'], $validated['idempotency_key']);
        } catch (ItemUnavailableException $exception) {
            return redirect()->back()->withErrors([$exception->getMessage()]);
        } catch (InsufficientCurrencyException) {
            return redirect()->back()->withErrors(["You don't have enough in-game currency to buy this"]);
        }

        return redirect()->route(RoutesWebFront::FRONT_SHOP)->with(['success' => "You bought {$item->name}. It's ready to use in-game."]);
    }
}
