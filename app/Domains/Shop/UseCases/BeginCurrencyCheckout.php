<?php

namespace App\Domains\Shop\UseCases;

use App\Core\Domains\Payment\Checkout;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\StripeProduct;
use Laravel\Cashier\Checkout as CashierCheckout;

final class BeginCurrencyCheckout
{
    public function __construct(
        private readonly Checkout $checkout,
    ) {}

    public function execute(Account $account, StripeProduct $currencyPack): CashierCheckout
    {
        return $this->checkout->oneTime(
            account: $account,
            priceId: $currencyPack->price_id,
            successRoute: route(RoutesWebFront::FRONT_SHOP_SUCCESS),
            cancelRoute: route(RoutesWebFront::FRONT_SHOP),
            quantity: 1,
        );
    }
}
