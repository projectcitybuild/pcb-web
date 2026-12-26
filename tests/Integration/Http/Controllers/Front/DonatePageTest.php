<?php

namespace Tests\Integration\Http\Controllers\Front;

use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\Donation;
use App\Models\Payment;

it('lists a public donation with the donor and its total amount', function () {
    $account = Account::factory()->create(['username' => 'PublicDonor']);
    $payment = Payment::factory()->for($account)->create([
        'paid_unit_amount' => 400,
        'paid_currency' => 'usd',
        'unit_quantity' => 3,
    ]);
    Donation::factory()->public()->for($account)->for($payment)->create(['created_at' => now()]);

    $this->get(route(RoutesWebFront::FRONT_DONATE))
        ->assertOk()
        ->assertSeeInOrder(['Recent Supporters', 'PublicDonor', '$12.00']);
});

it('lists a donation that was not made public as anonymous', function () {
    $account = Account::factory()->create(['username' => 'PrivateDonor']);
    $payment = Payment::factory()->for($account)->create([
        'paid_unit_amount' => 800,
        'paid_currency' => 'usd',
        'unit_quantity' => 1,
    ]);
    Donation::factory()->for($account)->for($payment)->create(['created_at' => now()]);

    $this->get(route(RoutesWebFront::FRONT_DONATE))
        ->assertOk()
        ->assertSeeInOrder(['Recent Supporters', 'Anonymous', '$8.00'])
        ->assertDontSee('PrivateDonor');
});

it('does not show the supporters list when there are no donations', function () {
    $this->get(route(RoutesWebFront::FRONT_DONATE))
        ->assertOk()
        ->assertDontSee('Recent Supporters');
});

it('lists a public donation without an account as anonymous', function () {
    $payment = Payment::factory()->create([
        'account_id' => null,
        'paid_unit_amount' => 500,
        'paid_currency' => 'usd',
        'unit_quantity' => 1,
    ]);
    Donation::factory()->public()->for($payment)->create(['account_id' => null, 'created_at' => now()]);

    $this->get(route(RoutesWebFront::FRONT_DONATE))
        ->assertOk()
        ->assertSeeInOrder(['Recent Supporters', 'Anonymous', '$5.00']);
});

it('shows the thank you page after checkout', function () {
    $this->get(route(RoutesWebFront::FRONT_DONATE_SUCCESS))
        ->assertOk()
        ->assertSee('Your payment is being processed by Stripe.');
});
