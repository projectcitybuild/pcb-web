<?php

namespace App\Domains\Shop\UseCases;

use App\Core\Domains\Payment\Checkout;
use App\Domains\Shop\Data\ProductAvailability;
use App\Domains\Shop\Exceptions\ProductUnavailableException;
use App\Domains\Shop\Services\ProductAvailabilityChecker;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\StripeProduct;
use Laravel\Cashier\Checkout as CashierCheckout;

final class BeginShopCheckout
{
    public function __construct(
        private readonly Checkout $checkout,
        private readonly ProductAvailabilityChecker $availabilityChecker,
    ) {}

    /**
     * @throws ProductUnavailableException
     */
    public function execute(Account $account, StripeProduct $product): CashierCheckout
    {
        $availability = $this->availabilityChecker->forProducts($account, $product->newCollection([$product]))[$product->id];
        if ($availability !== ProductAvailability::AVAILABLE) {
            throw new ProductUnavailableException($availability);
        }

        return $this->checkout->oneTime(
            account: $account,
            priceId: $product->price_id,
            successRoute: route(RoutesWebFront::FRONT_SHOP_SUCCESS),
            cancelRoute: route(RoutesWebFront::FRONT_SHOP),
            quantity: 1,
        );
    }
}
