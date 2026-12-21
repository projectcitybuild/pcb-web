<?php

namespace Tests\Integration\Front;

use App\Http\Routes\RoutesWebFront;
use App\Http\Routes\RoutesWebRedirects;
use App\Models\Account;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\DonationTier;
use App\Models\Payment;
use App\Models\Role;
use Symfony\Component\DomCrawler\Crawler;

it('shows an empty state when the account has no donations', function () {
    $this->actingAs(Account::factory()->create());

    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_DONATIONS))
        ->assertOk()
        ->assertSee('You have not made any donations');
});

it('marks the donations link as current on the donations page', function () {
    $this->actingAs(Account::factory()->create());

    $response = $this->get(route(RoutesWebFront::FRONT_ACCOUNT_DONATIONS))
        ->assertOk();

    $currentLinks = (new Crawler($response->getContent()))
        ->filterXPath('//nav[@aria-label="Account sections"]//a[@aria-current="page"]');

    expect($currentLinks->count())->toBe(1)
        ->and($currentLinks->text())->toBe('Donations');
});

it('uses the public site navbar in the account area', function () {
    $this->actingAs(Account::factory()->create());

    $response = $this->get(route(RoutesWebFront::FRONT_ACCOUNT_DONATIONS))
        ->assertOk();

    $portalLink = (new Crawler($response->getContent()))
        ->filterXPath('//nav[@data-sticky-navbar]//a[@href="'.route(RoutesWebRedirects::PORTAL).'"]');

    expect($portalLink->count())->toBe(1);
});

it('lists the account\'s perks, active first, and its donations, newest first', function () {
    $this->travelTo('2026-05-10 12:00:00');
    $account = Account::factory()->create();
    $olderDonation = Donation::factory()
        ->for($account)
        ->for(Payment::factory()->for($account)->state(['paid_unit_amount' => 300, 'paid_currency' => 'aud', 'unit_quantity' => 1]))
        ->create(['created_at' => '2026-01-05 10:00:00']);
    $newerDonation = Donation::factory()
        ->for($account)
        ->for(Payment::factory()->for($account)->state(['paid_unit_amount' => 1000, 'paid_currency' => 'usd', 'unit_quantity' => 1]))
        ->create(['created_at' => '2026-04-20 10:00:00']);
    DonationPerk::factory()
        ->for($account)
        ->for($olderDonation)
        ->for(DonationTier::factory()->for(Role::factory())->state(['name' => 'copper']))
        ->create(['is_active' => false, 'expires_at' => '2026-02-05 10:00:00']);
    DonationPerk::factory()
        ->for($account)
        ->for($newerDonation)
        ->for(DonationTier::factory()->for(Role::factory())->state(['name' => 'iron']))
        ->create(['is_active' => true, 'expires_at' => '2026-06-20 10:00:00']);

    $this->actingAs($account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_DONATIONS))
        ->assertOk()
        ->assertSeeInOrder(['Iron', 'Active', '20 Apr 2026', '20 Jun 2026', 'Copper', 'Expired', '5 Jan 2026', '5 Feb 2026'])
        ->assertSeeInOrder(['Donation history', '20 Apr 2026', '$10.00', 'USD', '5 Jan 2026', 'A$3.00', 'AUD']);
});

it('does not list donations made by other accounts', function () {
    $otherDonor = Account::factory()->create();
    Donation::factory()
        ->for($otherDonor)
        ->for(Payment::factory()->for($otherDonor)->state(['paid_unit_amount' => 4242, 'paid_currency' => 'usd']))
        ->create();

    $this->actingAs(Account::factory()->create())
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_DONATIONS))
        ->assertOk()
        ->assertSee('You have not made any donations')
        ->assertDontSee('$42.42');
});
