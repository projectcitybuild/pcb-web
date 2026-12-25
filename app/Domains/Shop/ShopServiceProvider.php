<?php

namespace App\Domains\Shop;

use App\Core\Domains\Payment\Events\PaymentCreated;
use App\Core\Domains\Payment\Events\PaymentReversed;
use App\Domains\Shop\Listeners\CurrencyPaymentListener;
use App\Domains\Shop\Listeners\TakeBackReversedCurrency;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class ShopServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(PaymentCreated::class, CurrencyPaymentListener::class);
        Event::listen(PaymentReversed::class, TakeBackReversedCurrency::class);
    }
}
