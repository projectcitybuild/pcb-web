<?php

use App\Core\Domains\Discord\Jobs\SyncDiscordRoleJob;
use App\Domains\Donations\Notifications\DonationPerkStartedNotification;
use App\Domains\Donations\UseCases\GetAnnualDonationStats;
use App\Domains\Donations\UseCases\ProcessDonation;
use App\Models\Account;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\DonationTier;
use App\Models\ExternalAccount;
use App\Models\Payment;
use App\Models\Role;
use App\Models\StripeProduct;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    $this->donorRole = Role::factory()->donor()->create();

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

    $this->processDonation = fn (array $overrides = []) => app(ProcessDonation::class)->execute(...[
        'account' => $this->account,
        'productId' => $this->payment->stripe_product,
        'priceId' => $this->payment->stripe_price,
        'paymentId' => $this->payment->id,
        'unitAmount' => 500,
        'unitQuantity' => 2,
        ...$overrides,
    ]);

    Notification::fake();
});

describe('Donation', function () {
    it('records the donation total for the payment', function () {
        ($this->processDonation)(['unitAmount' => 500, 'unitQuantity' => 3]);

        $this->assertDatabaseCount(Donation::tableName(), 1);
        $this->assertDatabaseHas(Donation::tableName(), [
            'account_id' => $this->account->id,
            'amount' => 1500,
            'payment_id' => $this->payment->id,
            'is_public' => false,
        ]);
    });

    it('creates a public Donation when the donor opted in', function () {
        ($this->processDonation)(['isPublic' => true]);

        $this->assertDatabaseHas(Donation::tableName(), [
            'payment_id' => $this->payment->id,
            'is_public' => true,
        ]);
    });

    it('rejects an invalid amount or quantity without recording anything', function (array $overrides, string $message) {
        expect(fn () => ($this->processDonation)($overrides))
            ->toThrow(function (HttpException $exception) use ($message) {
                expect($exception->getStatusCode())->toBe(400)
                    ->and($exception->getMessage())->toBe($message);
            });

        $this->assertDatabaseCount(Donation::tableName(), 0);
        $this->assertDatabaseCount(DonationPerk::tableName(), 0);
    })->with([
        'zero amount' => [['unitAmount' => 0], 'Amount paid was zero'],
        'negative amount' => [['unitAmount' => -500], 'Amount paid was zero'],
        'zero quantity' => [['unitQuantity' => 0], 'Quantity purchased was zero'],
        'negative quantity' => [['unitQuantity' => -1], 'Quantity purchased was zero'],
    ]);

    it('rolls back the donation when the Stripe product is unknown', function () {
        expect(fn () => ($this->processDonation)(['productId' => 'prod_unknown']))
            ->toThrow(RuntimeException::class, 'StripeProduct [prod_unknown]['.$this->payment->stripe_price.'] not found');

        $this->assertDatabaseCount(Donation::tableName(), 0);
        $this->assertDatabaseCount(DonationPerk::tableName(), 0);
        expect($this->account->roles()->whereKey($this->donorRole->id)->exists())->toBeFalse();
    });

    it('clears the cached annual donation stats', function () {
        Cache::forever(GetAnnualDonationStats::CACHE_KEY, 'stale stats');

        ($this->processDonation)();

        expect(Cache::has(GetAnnualDonationStats::CACHE_KEY))->toBeFalse();
    });

    it('does not create a second donation, extend the perk or notify again when the same payment is processed again', function () {
        $this->travelTo('2026-03-15 12:00:00');
        ($this->processDonation)(['unitQuantity' => 1]);
        $this->travelTo('2026-03-16 12:00:00');

        ($this->processDonation)(['unitQuantity' => 1]);

        $this->assertDatabaseCount(Donation::tableName(), 1);
        expect(DonationPerk::sole()->expires_at->toDateTimeString())->toBe('2026-04-15 12:00:00');
        Notification::assertSentToTimes($this->account, DonationPerkStartedNotification::class, 1);
    });
});

describe('donor role', function () {
    it('grants the donor role to the account', function () {
        ($this->processDonation)();

        $this->assertDatabaseHas('roles_accounts', [
            'account_id' => $this->account->id,
            'role_id' => $this->donorRole->id,
        ]);
    });

    it('keeps a single donor role when the account is already a donor', function () {
        $this->account->roles()->attach($this->donorRole);

        ($this->processDonation)();

        expect($this->account->roles()->whereKey($this->donorRole->id)->count())->toBe(1);
    });

    it('syncs the Discord roles of a linked account', function () {
        Bus::fake([SyncDiscordRoleJob::class]);
        $externalAccount = ExternalAccount::factory()->for($this->account)->create([
            'provider' => ExternalAccount::PROVIDER_DISCORD,
        ]);

        ($this->processDonation)();

        Bus::assertDispatched(
            SyncDiscordRoleJob::class,
            fn (SyncDiscordRoleJob $job): bool => $job->discordUserId === $externalAccount->provider_user_id,
        );
    });

    it('grants the donor role without a perk when the product has no donation tier', function () {
        $productWithoutTier = StripeProduct::factory()->create();

        ($this->processDonation)([
            'productId' => $productWithoutTier->product_id,
            'priceId' => $productWithoutTier->price_id,
        ]);

        $this->assertDatabaseHas(Donation::tableName(), ['payment_id' => $this->payment->id]);
        $this->assertDatabaseHas('roles_accounts', [
            'account_id' => $this->account->id,
            'role_id' => $this->donorRole->id,
        ]);
        $this->assertDatabaseCount(DonationPerk::tableName(), 0);
        Notification::assertNothingSent();
    });
});

describe('donation without an account', function () {
    it('records the donation but grants no role, perk or notification', function () {
        Bus::fake([SyncDiscordRoleJob::class]);
        $payment = Payment::factory()->product($this->product)->create(['account_id' => null]);

        ($this->processDonation)(['account' => null, 'paymentId' => $payment->id]);

        $this->assertDatabaseHas(Donation::tableName(), [
            'payment_id' => $payment->id,
            'account_id' => null,
            'amount' => 1000,
        ]);
        $this->assertDatabaseCount(DonationPerk::tableName(), 0);
        $this->assertDatabaseCount('roles_accounts', 0);
        Notification::assertNothingSent();
        Bus::assertNotDispatched(SyncDiscordRoleJob::class);
    });
});

describe('DonationPerk', function () {
    describe('without an active perk for the tier', function () {
        it('creates a perk that expires the bought number of months from now', function () {
            $this->travelTo('2026-03-15 12:00:00');

            ($this->processDonation)(['unitQuantity' => 2]);

            $this->assertDatabaseCount(DonationPerk::tableName(), 1);
            $this->assertDatabaseHas(DonationPerk::tableName(), [
                'donation_id' => Donation::sole()->id,
                'donation_tier_id' => $this->donationTier->id,
                'account_id' => $this->account->id,
                'is_active' => true,
                'expires_at' => '2026-05-15 12:00:00',
            ]);
        });

        it('overflows into the following month when the current day does not exist in the expiry month', function () {
            $this->travelTo('2026-01-31 12:00:00');

            ($this->processDonation)(['unitQuantity' => 1]);

            expect(DonationPerk::sole()->expires_at->toDateTimeString())->toBe('2026-03-03 12:00:00');
        });

        it('sends a "started" notification with the expiry date', function () {
            $this->travelTo('2026-03-15 12:00:00');

            ($this->processDonation)(['unitQuantity' => 2]);

            Notification::assertSentTo(
                $this->account,
                DonationPerkStartedNotification::class,
                fn (DonationPerkStartedNotification $notification): bool => in_array(
                    'Your period of donor perks has now begun and will expire on May 15, 2026',
                    $notification->toMail($this->account)->introLines,
                    true,
                ),
            );
        });

        it('creates a new perk instead of reactivating an inactive one', function () {
            $this->travelTo('2026-03-15 12:00:00');
            $inactivePerk = DonationPerk::factory()
                ->for($this->account)
                ->for($this->donationTier)
                ->for(Donation::factory()->for($this->account))
                ->inactive()
                ->create(['expires_at' => '2026-06-01 00:00:00']);

            ($this->processDonation)(['unitQuantity' => 2]);

            $this->assertDatabaseCount(DonationPerk::tableName(), 2);
            $this->assertDatabaseHas(DonationPerk::tableName(), [
                'id' => $inactivePerk->id,
                'is_active' => false,
                'expires_at' => '2026-06-01 00:00:00',
            ]);
            $this->assertDatabaseHas(DonationPerk::tableName(), [
                'donation_tier_id' => $this->donationTier->id,
                'is_active' => true,
                'expires_at' => '2026-05-15 12:00:00',
            ]);
            Notification::assertSentTo($this->account, DonationPerkStartedNotification::class);
        });

        it('creates a new perk when the active perk belongs to a different tier', function () {
            $this->travelTo('2026-03-15 12:00:00');
            $otherTierPerk = DonationPerk::factory()
                ->for($this->account)
                ->for(DonationTier::factory()->for(Role::factory()))
                ->for(Donation::factory()->for($this->account))
                ->create(['expires_at' => '2026-06-01 00:00:00']);

            ($this->processDonation)(['unitQuantity' => 2]);

            $this->assertDatabaseHas(DonationPerk::tableName(), [
                'id' => $otherTierPerk->id,
                'expires_at' => '2026-06-01 00:00:00',
            ]);
            $this->assertDatabaseHas(DonationPerk::tableName(), [
                'donation_tier_id' => $this->donationTier->id,
                'expires_at' => '2026-05-15 12:00:00',
            ]);
        });
    });

    describe('with an active perk for the tier', function () {
        it('extends the perk from its current expiry date', function () {
            $this->travelTo('2026-03-15 12:00:00');
            $donation = Donation::factory()->for($this->account)->create();
            $perk = DonationPerk::factory()
                ->for($this->account)
                ->for($this->donationTier)
                ->for($donation)
                ->create(['expires_at' => '2026-03-17 08:00:00']);

            ($this->processDonation)(['unitQuantity' => 2]);

            $this->assertDatabaseCount(DonationPerk::tableName(), 1);
            $this->assertDatabaseHas(DonationPerk::tableName(), [
                'id' => $perk->id,
                'donation_id' => $donation->id,
                'is_active' => true,
                'expires_at' => '2026-05-17 08:00:00',
            ]);
        });

        it('extends the perk from now when it is still active but past its expiry date', function () {
            $this->travelTo('2026-03-15 12:00:00');
            $perk = DonationPerk::factory()
                ->for($this->account)
                ->for($this->donationTier)
                ->for(Donation::factory()->for($this->account))
                ->create(['expires_at' => '2026-03-15 06:00:00']);

            ($this->processDonation)(['unitQuantity' => 2]);

            $this->assertDatabaseCount(DonationPerk::tableName(), 1);
            $this->assertDatabaseHas(DonationPerk::tableName(), [
                'id' => $perk->id,
                'is_active' => true,
                'expires_at' => '2026-05-15 12:00:00',
            ]);
        });

        it('extends the perk that expires last when the account has several', function () {
            $this->travelTo('2026-03-15 12:00:00');
            $earlierPerk = DonationPerk::factory()
                ->for($this->account)
                ->for($this->donationTier)
                ->for(Donation::factory()->for($this->account))
                ->create(['expires_at' => '2026-04-01 00:00:00']);
            $laterPerk = DonationPerk::factory()
                ->for($this->account)
                ->for($this->donationTier)
                ->for(Donation::factory()->for($this->account))
                ->create(['expires_at' => '2026-05-01 00:00:00']);

            ($this->processDonation)(['unitQuantity' => 1]);

            $this->assertDatabaseHas(DonationPerk::tableName(), ['id' => $earlierPerk->id, 'expires_at' => '2026-04-01 00:00:00']);
            $this->assertDatabaseHas(DonationPerk::tableName(), ['id' => $laterPerk->id, 'expires_at' => '2026-06-01 00:00:00']);
        });

        it('does not send a "started" notification', function () {
            DonationPerk::factory()
                ->for($this->account)
                ->for($this->donationTier)
                ->for(Donation::factory()->for($this->account))
                ->notExpired()
                ->create();

            ($this->processDonation)();

            Notification::assertNothingSent();
        });
    });
});

describe('concurrent donations from different payments', function () {
    it('stacks the duration of both donations onto one perk', function () {
        $this->travelTo('2026-03-15 12:00:00');
        $secondPayment = Payment::factory()
            ->for($this->account)
            ->product($this->product)
            ->create();

        ($this->processDonation)(['unitQuantity' => 2]);
        ($this->processDonation)(['paymentId' => $secondPayment->id, 'unitQuantity' => 2]);

        $this->assertDatabaseCount(Donation::tableName(), 2);
        expect(DonationPerk::sole()->expires_at->toDateTimeString())->toBe('2026-07-15 12:00:00');
    });

    it('locks the account row before reading perks so concurrent fulfilments are serialised', function () {
        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries) {
            $queries[] = $query->sql;
        });

        ($this->processDonation)();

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
