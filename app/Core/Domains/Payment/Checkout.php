<?php

namespace App\Core\Domains\Payment;

use App\Models\Account;
use Laravel\Cashier\Checkout as CashierCheckout;

final class Checkout
{
    /**
     * The metadata is stored on the subscription, so Stripe copies it onto every invoice line it bills.
     *
     * @param  array<string, string>  $metadata
     */
    public function subscription(
        Account $account,
        string $productName,
        string $priceId,
        string $successRoute,
        string $cancelRoute,
        array $metadata = [],
    ): CashierCheckout {
        $redirects = [
            'success_url' => $successRoute,
            'cancel_url' => $cancelRoute,
        ];
        return $account
            ->newSubscription($productName, $priceId)
            ->withMetadata($metadata)
            ->checkout($redirects);
    }

    /**
     * The metadata is stored on the checkout session, and returned with its webhook events.
     *
     * @param  array<string, string>  $metadata
     */
    public function oneTime(
        Account $account,
        string $priceId,
        string $successRoute,
        string $cancelRoute,
        int $quantity,
        array $metadata = [],
    ): CashierCheckout {
        $sessionOptions = [
            'success_url' => $successRoute,
            'cancel_url' => $cancelRoute,
        ];
        if ($metadata !== []) {
            $sessionOptions['metadata'] = $metadata;
        }
        $item = [$priceId => $quantity];

        return $account->checkout($item, $sessionOptions);
    }
}
