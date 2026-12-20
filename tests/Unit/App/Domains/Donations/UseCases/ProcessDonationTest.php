<?php

use App\Domains\Donations\Notifications\DonationPerkStartedNotification;
use App\Domains\Donations\UseCases\ProcessDonation;
use App\Models\Account;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\DonationTier;
use App\Models\Payment;
use App\Models\Role;
use App\Models\StripeProduct;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Role::factory()->donor()->create();

    $this->donationTier = DonationTier::factory()
        ->for(Role::factory())
        ->create();

    $this->product = StripeProduct::factory()
        ->for($this->donationTier)
        ->create();

    $this->account = Account::factory()
        ->create();

    $this->payment = Payment::factory()
        ->for($this->account)
        ->product($this->product)
        ->create();

    Notification::fake();
});

it('creates Donation', function () {
    $processDonation = app(ProcessDonation::class);
    $processDonation->execute(
        account: $this->account,
        productId: $this->payment->stripe_product,
        priceId: $this->payment->stripe_price,
        paymentId: $this->payment->id,
        unitAmount: 500,
        unitQuantity: 2,
    );

    $this->assertDatabaseHas(Donation::tableName(), [
        'account_id' => $this->account->id,
        'amount' => 1000,
        'payment_id' => $this->payment->id,
        'is_public' => false,
    ]);
});

it('creates a public Donation when the donor opted in', function () {
    app(ProcessDonation::class)->execute(
        account: $this->account,
        productId: $this->payment->stripe_product,
        priceId: $this->payment->stripe_price,
        paymentId: $this->payment->id,
        unitAmount: 500,
        unitQuantity: 1,
        isPublic: true,
    );

    $this->assertDatabaseHas(Donation::tableName(), [
        'payment_id' => $this->payment->id,
        'is_public' => true,
    ]);
});

describe('DonationPerk', function () {
    describe('created', function () {
        it('if absent', function () {
            $this->freezeTime(function (Carbon $now) {
                $processDonation = app(ProcessDonation::class);
                $processDonation->execute(
                    account: $this->account,
                    productId: $this->payment->stripe_product,
                    priceId: $this->payment->stripe_price,
                    paymentId: $this->payment->id,
                    unitAmount: 500,
                    unitQuantity: 2,
                );

                $this->assertDatabaseHas(DonationPerk::tableName(), [
                    'donation_tier_id' => $this->donationTier->id,
                    'account_id' => $this->account->id,
                    'is_active' => true,
                    'expires_at' => $now->addMonths(2),
                ]);
            });
        });

        it('if expired exists', function ($perk) {
            $this->freezeTime(function (Carbon $now) {
                $processDonation = app(ProcessDonation::class);
                $processDonation->execute(
                    account: $this->account,
                    productId: $this->payment->stripe_product,
                    priceId: $this->payment->stripe_price,
                    paymentId: $this->payment->id,
                    unitAmount: 500,
                    unitQuantity: 2,
                );

                $this->assertDatabaseHas(DonationPerk::tableName(), [
                    'donation_tier_id' => $this->donationTier->id,
                    'account_id' => $this->account->id,
                    'is_active' => true,
                    'expires_at' => $now->addMonths(2),
                ]);
            });
        })->with([
            fn () => DonationPerk::factory()
                ->for($this->account)
                ->for($this->donationTier)
                ->for(Donation::factory()->for($this->account))
                ->expired()
                ->create(),
            fn () => DonationPerk::factory()
                ->for($this->account)
                ->for($this->donationTier)
                ->for(Donation::factory()->for($this->account))
                ->inactive()
                ->create(),
        ]);

        it('sends "started" notification', function () {
            $processDonation = app(ProcessDonation::class);
            $processDonation->execute(
                account: $this->account,
                productId: $this->payment->stripe_product,
                priceId: $this->payment->stripe_price,
                paymentId: $this->payment->id,
                unitAmount: 500,
                unitQuantity: 2,
            );
            Notification::assertSentTo(
                $this->account,
                DonationPerkStartedNotification::class,
            );
        });
    });

    describe('if active exists', function () {
        it('does not send "started" notifications', function () {
            DonationPerk::factory()
                ->for($this->account)
                ->for($this->donationTier)
                ->for(Donation::factory()->for($this->account))
                ->create();

            $processDonation = app(ProcessDonation::class);
            $processDonation->execute(
                account: $this->account,
                productId: $this->payment->stripe_product,
                priceId: $this->payment->stripe_price,
                paymentId: $this->payment->id,
                unitAmount: 500,
                unitQuantity: 2,
            );
            Notification::assertNothingSent();
        });

        it('extends expiry date', function () {
            $this->freezeTime(function (Carbon $now) {
                $donation = Donation::factory()
                    ->for($this->account)
                    ->create();

                $originalExpiry = now()->addDays(2);
                $perk = DonationPerk::factory()
                    ->for($this->account)
                    ->for($this->donationTier)
                    ->for($donation)
                    ->create(['expires_at' => $originalExpiry]);

                $processDonation = app(ProcessDonation::class);
                $processDonation->execute(
                    account: $this->account,
                    productId: $this->payment->stripe_product,
                    priceId: $this->payment->stripe_price,
                    paymentId: $this->payment->id,
                    unitAmount: 500,
                    unitQuantity: 2,
                );

                $this->assertDatabaseHas(DonationPerk::tableName(), [
                    'id' => $perk->id,
                    'donation_id' => $donation->id,
                    'donation_tier_id' => $this->donationTier->id,
                    'account_id' => $this->account->id,
                    'is_active' => true,
                    'expires_at' => $originalExpiry->addMonths(2),
                ]);
            });
        });

        it('extends from now if already past expiry dte', function () {
            $this->freezeTime(function (Carbon $now) {
                $donation = Donation::factory()
                    ->for($this->account)
                    ->create();

                $originalExpiry = now()->subDay();
                $perk = DonationPerk::factory()
                    ->for($this->account)
                    ->for($this->donationTier)
                    ->for($donation)
                    ->create(['expires_at' => $originalExpiry]);

                $processDonation = app(ProcessDonation::class);
                $processDonation->execute(
                    account: $this->account,
                    productId: $this->payment->stripe_product,
                    priceId: $this->payment->stripe_price,
                    paymentId: $this->payment->id,
                    unitAmount: 500,
                    unitQuantity: 2,
                );

                $this->assertDatabaseHas(DonationPerk::tableName(), [
                    'id' => $perk->id,
                    'donation_id' => $donation->id,
                    'donation_tier_id' => $this->donationTier->id,
                    'account_id' => $this->account->id,
                    'is_active' => true,
                    'expires_at' => $now->addMonths(2),
                ]);
            });
        });
    });
});

describe('concurrent donations from different payments', function () {
    it('stacks the duration of both donations onto an existing perk', function () {
        $this->freezeTime(function (Carbon $now) {
            $secondPayment = Payment::factory()
                ->for($this->account)
                ->product($this->product)
                ->create();

            $processDonation = app(ProcessDonation::class);
            $processDonation->execute(
                account: $this->account,
                productId: $this->payment->stripe_product,
                priceId: $this->payment->stripe_price,
                paymentId: $this->payment->id,
                unitAmount: 500,
                unitQuantity: 2,
            );
            $processDonation->execute(
                account: $this->account,
                productId: $secondPayment->stripe_product,
                priceId: $secondPayment->stripe_price,
                paymentId: $secondPayment->id,
                unitAmount: 500,
                unitQuantity: 2,
            );

            expect(DonationPerk::count())->toBe(1);
            expect(DonationPerk::sole()->expires_at->toDateTimeString())
                ->toBe($now->copy()->addMonths(4)->toDateTimeString());
        });
    });

    it('locks the account row before reading perks so concurrent fulfilments are serialised', function () {
        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries) {
            $queries[] = $query->sql;
        });

        app(ProcessDonation::class)->execute(
            account: $this->account,
            productId: $this->payment->stripe_product,
            priceId: $this->payment->stripe_price,
            paymentId: $this->payment->id,
            unitAmount: 500,
            unitQuantity: 2,
        );

        $accountLockIndex = collect($queries)->search(
            fn (string $sql) => str_contains($sql, 'from `accounts`') && str_contains($sql, 'for update'),
        );
        $perkReadIndex = collect($queries)->search(
            fn (string $sql) => str_contains($sql, 'from `donation_perks`') && ! str_contains($sql, 'insert'),
        );

        expect($accountLockIndex)->not->toBeFalse();
        expect($perkReadIndex)->not->toBeFalse();
        expect($accountLockIndex)->toBeLessThan($perkReadIndex);
    });
});

it('does not create a second donation or extend the perk when the same payment is processed again', function () {
    $processDonation = app(ProcessDonation::class);
    $arguments = [
        'account' => $this->account,
        'productId' => $this->payment->stripe_product,
        'priceId' => $this->payment->stripe_price,
        'paymentId' => $this->payment->id,
        'unitAmount' => 500,
        'unitQuantity' => 1,
    ];

    $processDonation->execute(...$arguments);
    $expiresAt = DonationPerk::sole()->expires_at;

    $processDonation->execute(...$arguments);

    $this->assertDatabaseCount(Donation::tableName(), 1);
    expect(DonationPerk::sole()->expires_at->equalTo($expiresAt))->toBeTrue();
});
