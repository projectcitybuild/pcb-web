<?php

use App\Core\Domains\Payment\Data\PaymentType;

it('maps a Stripe price type to a payment type', function (string $stripeType, PaymentType $paymentType, bool $isSubscription) {
    $type = PaymentType::fromString($stripeType);

    expect($type)->toBe($paymentType)
        ->and($type->isSubscription())->toBe($isSubscription);
})->with([
    'one-time price' => ['one_time', PaymentType::ONE_TIME, false],
    'recurring price' => ['recurring', PaymentType::SUBSCRIPTION, true],
    'unrecognised price' => ['metered', PaymentType::UNKNOWN, false],
    'empty price type' => ['', PaymentType::UNKNOWN, false],
]);
