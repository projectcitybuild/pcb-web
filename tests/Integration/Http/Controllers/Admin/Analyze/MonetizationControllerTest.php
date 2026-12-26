<?php

use App\Domains\Permissions\WebAnalyzePermission;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Donation;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use App\Models\Payment;
use App\Models\StripeProduct;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    $this->travelTo('2026-07-31 12:00:00');

    $this->playerOn = function (array $days, ?Account $account = null): MinecraftPlayer {
        $player = MinecraftPlayer::factory()->create(['account_id' => $account?->id]);
        foreach ($days as $day) {
            MinecraftPlayerSession::create([
                'player_id' => $player->id,
                'seconds' => 60,
                'starts_at' => "$day 10:00:00",
                'ends_at' => "$day 10:01:00",
            ]);
        }

        return $player;
    };
    $this->pay = fn (?Account $account, string $paidAt, int $amount, array $attributes = []): Payment => Payment::factory()->create([
        'account_id' => $account?->id,
        'paid_currency' => 'usd',
        'paid_unit_amount' => $amount,
        'original_currency' => 'usd',
        'original_unit_amount' => $amount,
        'unit_quantity' => 1,
        'created_at' => $paidAt,
        ...$attributes,
    ]);
    $this->visitPage = fn (string $from = '2026-07-25', string $to = '2026-07-31') => $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_MONETIZATION, ['from' => $from, 'to' => $to]))
        ->assertOk();

    $this->regularDays = ['2026-07-02', '2026-07-10', '2026-07-11', '2026-07-12', '2026-07-26'];
});

it('is only for staff who can see both analytics and donations', function (array $permissions, int $status) {
    $this->actingAs($this->createStaffAccountWithPermissions($permissions))
        ->get(route(RoutesWebAdmin::ANALYZE_MONETIZATION))
        ->assertStatus($status);
})->with([
    'both' => [[WebAnalyzePermission::VIEW->value, WebManagePermission::DONATIONS_VIEW->value], 200],
    'only analytics' => [[WebAnalyzePermission::VIEW->value], 403],
    'only donations' => [[WebManagePermission::DONATIONS_VIEW->value], 403],
]);

it('splits the regulars by whether they paid', function () {
    [$payer, $formerPayer, $neverPaid] = Account::factory()->count(3)->create();
    ($this->playerOn)($this->regularDays, $payer);
    ($this->pay)($payer, '2026-07-25 00:00:00', 500);
    ($this->playerOn)($this->regularDays, $formerPayer);
    ($this->pay)($formerPayer, '2026-07-24 23:59:59', 500);
    ($this->playerOn)($this->regularDays, $neverPaid);
    ($this->playerOn)($this->regularDays);
    // The first day is 31 days before the end of the range, so this is not a regular.
    ($this->playerOn)(['2026-07-01', ...array_slice($this->regularDays, 1)], $payer);

    ($this->visitPage)()->assertInertia(fn (Assert $page) => $page
        ->component('Monetization/MonetizationDashboard')
        ->where('regulars', ['paidInRange' => 1, 'paidBefore' => 1, 'neverPaid' => 1, 'notLinked' => 1])
        ->where('current.regulars', 4)
        ->where('current.payingRegulars', 1)
    );
});

it('compares how many active players paid with the days before the range', function () {
    [$first, $second] = Account::factory()->count(2)->create();
    ($this->playerOn)(['2026-07-20', '2026-07-26'], $first);
    ($this->playerOn)(['2026-07-26'], $second);
    ($this->pay)($first, '2026-07-20 10:00:00', 1000);
    ($this->pay)($first, '2026-07-26 10:00:00', 500);
    ($this->pay)($first, '2026-07-27 10:00:00', 700);
    // Paid, but did not play
    ($this->pay)(Account::factory()->create(), '2026-07-27 10:00:00', 1800);

    ($this->visitPage)()->assertInertia(fn (Assert $page) => $page
        ->where('current', [
            'amountKept' => 3000, 'amountReturned' => 0, 'payers' => 2, 'amountPerPayer' => 1500,
            'players' => 2, 'payingPlayers' => 1, 'regulars' => 0, 'payingRegulars' => 0,
        ])
        ->where('previous', [
            'amountKept' => 1000, 'amountReturned' => 0, 'payers' => 1, 'amountPerPayer' => 1000,
            'players' => 1, 'payingPlayers' => 1, 'regulars' => 0, 'payingRegulars' => 0,
        ])
    );
});

it('compares today with the same part of the day before', function () {
    [$early, $late] = Account::factory()->count(2)->create();
    ($this->playerOn)(['2026-07-30'], $early);
    ($this->pay)($early, '2026-07-30 11:00:00', 500);
    ($this->pay)($late, '2026-07-30 13:00:00', 700);
    $this->travelTo('2026-07-31 09:00:00');
    ($this->visitPage)('2026-07-31')->assertInertia(fn (Assert $page) => $page
        ->where('previous.amountKept', 0)
        ->where('previous.players', 0)
    );

    $this->travelTo('2026-07-31 12:00:00');
    ($this->visitPage)('2026-07-31')->assertInertia(fn (Assert $page) => $page
        ->where('previous.amountKept', 500)
        ->where('previous.payers', 1)
        ->where('previous.players', 1)
    );
});

it('separates donations from currency by how often players play', function () {
    $pack = StripeProduct::factory()->currencyPack()->create();
    $currency = ['stripe_product' => $pack->product_id, 'stripe_price' => $pack->price_id];
    [$donor, $buyer, $formerPayer] = Account::factory()->count(3)->create();
    ($this->playerOn)($this->regularDays, $donor);
    ($this->pay)($donor, '2026-07-26 10:00:00', 500);
    ($this->pay)($donor, '2026-07-26 11:00:00', 300, $currency);
    ($this->playerOn)(['2026-07-10', '2026-07-11'], $buyer);
    ($this->pay)($buyer, '2026-07-26 12:00:00', 200, $currency);
    ($this->playerOn)(['2026-07-10'], $formerPayer);
    ($this->pay)($formerPayer, '2025-01-01 00:00:00', 500);

    ($this->visitPage)()->assertInertia(fn (Assert $page) => $page
        ->where('playFrequency', [
            ['minDays' => 5, 'maxDays' => null, 'players' => 1, 'donated' => 1, 'boughtCurrency' => 1, 'paid' => 1, 'everPaid' => 1],
            ['minDays' => 2, 'maxDays' => 4, 'players' => 1, 'donated' => 0, 'boughtCurrency' => 1, 'paid' => 1, 'everPaid' => 1],
            ['minDays' => 1, 'maxDays' => 1, 'players' => 1, 'donated' => 0, 'boughtCurrency' => 0, 'paid' => 0, 'everPaid' => 1],
        ])
        ->where('timeline.1', ['start' => '2026-07-26', 'donations' => 500, 'currency' => 500, 'newPayers' => 2, 'returningPayers' => 0])
    );
});

it('does not count money that was returned, or who paid it', function () {
    [$refunded, $partlyRefunded] = Account::factory()->count(2)->create();
    ($this->playerOn)($this->regularDays, $refunded);
    ($this->pay)($refunded, '2026-07-26 10:00:00', 1000, ['refunded_amount' => 1000, 'reversed_at' => now()]);
    // Paid AUD 30.00 for USD 20.00, and got a third back
    ($this->pay)($partlyRefunded, '2026-07-26 10:00:00', 2000, ['paid_currency' => 'aud', 'paid_unit_amount' => 3000, 'refunded_amount' => 1000]);

    ($this->visitPage)()->assertInertia(fn (Assert $page) => $page
        ->where('current.amountKept', 1333)
        ->where('current.amountReturned', 1667)
        ->where('current.payers', 1)
        ->where('regulars.neverPaid', 1)
    );
});

it('tells the first payment of a person from later ones', function () {
    $account = Account::factory()->create();
    ($this->pay)($account, '2026-07-26 10:00:00', 500);
    ($this->pay)($account, '2026-07-28 10:00:00', 500);

    ($this->visitPage)()->assertInertia(fn (Assert $page) => $page
        ->where('timeline', fn ($timeline): bool => collect($timeline)->pluck('newPayers')->all() === [0, 1, 0, 0, 0, 0, 0]
            && collect($timeline)->pluck('returningPayers')->all() === [0, 0, 0, 1, 0, 0, 0])
    );
});

it('counts donations that staff added by hand, and money without an account', function () {
    $donor = Account::factory()->create();
    Donation::factory()->create(['account_id' => $donor->id, 'amount' => 1000, 'created_at' => '2026-07-26 10:00:00']);
    // The same money as its payment, so it counts once
    $payment = ($this->pay)(null, '2026-07-26 10:00:00', 2500);
    Donation::factory()->create(['payment_id' => $payment->id, 'amount' => 2500, 'created_at' => '2026-07-26 10:00:00']);

    ($this->visitPage)()->assertInertia(fn (Assert $page) => $page
        ->where('current.amountKept', 3500)
        ->where('current.payers', 1)
        ->where('anonymousPayments', 1)
        ->where('amounts', fn ($amounts): bool => collect($amounts)->pluck('payers', 'from')->all() === [0 => 0, 1000 => 1, 2500 => 0, 5000 => 0, 10000 => 0])
    );
});
