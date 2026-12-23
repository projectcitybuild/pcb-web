<?php

namespace App\Http\Controllers\Front;

use App\Domains\Shop\Exceptions\ProductUnavailableException;
use App\Domains\Shop\Services\ProductAvailabilityChecker;
use App\Domains\Shop\UseCases\BeginShopCheckout;
use App\Http\Controllers\WebController;
use App\Models\StripeProduct;
use Illuminate\Http\Request;

final class ShopController extends WebController
{
    public function index(Request $request, ProductAvailabilityChecker $availabilityChecker)
    {
        $products = StripeProduct::whereForShop()
            ->where('is_listed', true)
            ->with('perks.perk')
            ->orderBy('name')
            ->get();

        $account = $request->user();

        return view('front.pages.shop.shop', [
            'products' => $products,
            'availability' => $account === null ? [] : $availabilityChecker->forProducts($account, $products),
        ]);
    }

    public function success()
    {
        return view('front.pages.shop.shop-thanks');
    }

    public function checkout(Request $request, BeginShopCheckout $beginShopCheckout)
    {
        $account = $request->user();
        if ($account === null) {
            return redirect()->back()->withErrors(['You must be logged-in to make a purchase']);
        }

        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
        ]);

        $product = StripeProduct::whereForShop()
            ->where('is_listed', true)
            ->findOrFail($validated['product_id']);

        try {
            return $beginShopCheckout->execute($account, $product);
        } catch (ProductUnavailableException $exception) {
            return redirect()->back()->withErrors([$exception->getMessage()]);
        }
    }
}
