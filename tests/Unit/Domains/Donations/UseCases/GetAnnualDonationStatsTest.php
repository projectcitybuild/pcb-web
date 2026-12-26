<?php

use App\Core\Domains\Payment\UseCases\RecordRefund;
use App\Domains\Donations\UseCases\GetAnnualDonationStats;
use App\Models\Donation;
use App\Models\Payment;

beforeEach(function () {
    config(['donations.target_funding' => 1000]);
    $this->travelTo('2026-06-15 12:00:00');

    $this->donationPaying = fn (int $originalUnitAmount, int $unitQuantity, string $createdAt) => Donation::factory()
        ->for(Payment::factory()->state([
            'original_unit_amount' => $originalUnitAmount,
            'unit_quantity' => $unitQuantity,
        ]))
        ->create(['created_at' => $createdAt]);
});

it('totals the original amount of every unit paid this year, in whole dollars', function () {
    ($this->donationPaying)(500, 3, '2026-01-01 00:00:00');
    ($this->donationPaying)(250, 1, '2026-06-15 11:00:00');

    $stats = app(GetAnnualDonationStats::class)->get();

    expect($stats->fundingGoalAmount)->toBe(1000)
        ->and($stats->amountRaisedThisYear)->toBe(18)
        ->and($stats->remainingAmountToReachGoal)->toBe(983)
        ->and($stats->donationCountThisYear)->toBe(2);
});

it('ignores donations from previous years and donations without a payment', function () {
    ($this->donationPaying)(500, 1, '2026-02-01 00:00:00');
    ($this->donationPaying)(9900, 1, '2025-12-31 23:59:59');
    Donation::factory()->create(['amount' => 9900, 'created_at' => '2026-03-01 00:00:00']);

    $stats = app(GetAnnualDonationStats::class)->get();

    expect($stats->amountRaisedThisYear)->toBe(5)
        ->and($stats->donationCountThisYear)->toBe(1);
});

it('takes off the refunded share of a payment in another currency', function () {
    $donation = ($this->donationPaying)(1000, 2, '2026-02-01 00:00:00');
    // The customer paid 30 AUD for 20 USD, and got half back.
    $donation->payment->update(['paid_currency' => 'aud', 'paid_unit_amount' => 1500, 'refunded_amount' => 1500]);

    $stats = app(GetAnnualDonationStats::class)->get();

    expect($stats->amountRaisedThisYear)->toBe(10)
        ->and($stats->remainingAmountToReachGoal)->toBe(990)
        ->and($stats->donationCountThisYear)->toBe(1);
});

it('stops counting a donation once its money is returned', function (Closure $returnMoney) {
    ($this->donationPaying)(500, 1, '2026-02-01 00:00:00');
    $returned = ($this->donationPaying)(9900, 1, '2026-02-02 00:00:00');
    $getAnnualDonationStats = app(GetAnnualDonationStats::class);
    $before = $getAnnualDonationStats->get();

    $returnMoney(app(RecordRefund::class), $returned->payment);
    $after = $getAnnualDonationStats->get();

    expect($before->amountRaisedThisYear)->toBe(104)
        ->and($after->amountRaisedThisYear)->toBe(5)
        ->and($after->donationCountThisYear)->toBe(1);
})->with([
    'refund' => [fn (RecordRefund $recordRefund, Payment $payment) => $recordRefund->refunded($payment, $payment->paid_unit_amount, isFullRefund: true)],
    'dispute' => [fn (RecordRefund $recordRefund, Payment $payment) => $recordRefund->disputed($payment)],
]);

it('reports nothing remaining once the goal is exceeded', function () {
    ($this->donationPaying)(60000, 2, '2026-02-01 00:00:00');

    $stats = app(GetAnnualDonationStats::class)->get();

    expect($stats->amountRaisedThisYear)->toBe(1200)
        ->and($stats->remainingAmountToReachGoal)->toBe(0);
});

it('reports the whole goal remaining when nothing was donated this year', function () {
    $stats = app(GetAnnualDonationStats::class)->get();

    expect($stats->amountRaisedThisYear)->toBe(0)
        ->and($stats->remainingAmountToReachGoal)->toBe(1000)
        ->and($stats->donationCountThisYear)->toBe(0);
});

it('serves cached stats until the cache is cleared', function () {
    ($this->donationPaying)(500, 1, '2026-02-01 00:00:00');
    $getAnnualDonationStats = app(GetAnnualDonationStats::class);
    $getAnnualDonationStats->get();
    ($this->donationPaying)(500, 1, '2026-02-02 00:00:00');

    $cached = $getAnnualDonationStats->get();
    cache()->forget(GetAnnualDonationStats::CACHE_KEY);
    $recalculated = $getAnnualDonationStats->get();

    expect($cached->donationCountThisYear)->toBe(1)
        ->and($recalculated->donationCountThisYear)->toBe(2);
});
