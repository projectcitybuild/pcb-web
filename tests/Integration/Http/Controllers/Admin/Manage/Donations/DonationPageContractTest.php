<?php

use App\Domains\Donations\UseCases\GetAnnualDonationStats;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\Fluent\AssertableJson as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(fn () => config(['donations.aud_to_usd_rate' => 0.65]));

it('serializes donation list and edit pages through the donation DTO', function () {
    config(['inertia.ssr.enabled' => false]);

    $manager = $this->createStaffAccountWithPermissions([
        WebManagePermission::DONATIONS_VIEW->value,
        WebManagePermission::DONATIONS_EDIT->value,
        WebManagePermission::ACCOUNTS_VIEW_EMAIL->value,
    ]);
    $account = Account::factory()->create([
        'username' => 'contract-donor',
        'email' => 'private-donor@example.test',
    ]);
    $payment = Payment::factory()->create([
        'original_currency' => 'aud',
        'original_unit_amount' => 2500,
        'unit_quantity' => 2,
    ]);
    $donation = Donation::factory()->create([
        'account_id' => $account->id,
        'payment_id' => $payment->id,
        'amount' => 3250,
    ]);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_DONATIONS_EDIT, $donation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Donations/DonationEdit')
            ->where('donation.id', $donation->id)
            ->where('donation.amount', 3250)
            ->where('donation.amount_aud', 50)
        );

    $version = $this->actingAs($manager)
        ->withHeader('X-Inertia', 'true')
        ->get(route(RoutesWebAdmin::MANAGE_DONATIONS_INDEX))
        ->headers->get('X-Inertia-Version');

    $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => $version,
        'X-Inertia-Partial-Component' => 'Donations/DonationList',
        'X-Inertia-Partial-Data' => 'donations',
    ])
        ->get(route(RoutesWebAdmin::MANAGE_DONATIONS_INDEX))
        ->assertOk()
        ->assertJsonPath('props.donations.data.0.id', $donation->id)
        ->assertJsonPath('props.donations.data.0.account.username', 'contract-donor')
        ->assertJsonPath('props.donations.data.0.account.email', 'private-donor@example.test')
        ->assertJsonPath('props.donations.data.0.payment.original_unit_amount', 2500)
        ->assertJsonPath('props.donations.data.0.payment.unit_quantity', 2);
});

it('lists donations as JSON, newest first by default', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::DONATIONS_VIEW->value]);
    $older = Donation::factory()->create(['created_at' => '2026-01-01 00:00:00']);
    $newer = Donation::factory()->create(['created_at' => '2026-02-01 00:00:00']);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_DONATIONS_INDEX))
        ->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonPath('data.0.id', $newer->id)
        ->assertJsonPath('data.1.id', $older->id);
});

it('shows a donation with its donor and payment', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::DONATIONS_VIEW->value]);
    $account = Account::factory()->create(['username' => 'shown-donor', 'email' => 'donor@example.test']);
    $payment = Payment::factory()->for($account)->create(['paid_unit_amount' => 1234]);
    $donation = Donation::factory()->for($account)->for($payment)->create();

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_DONATIONS_SHOW, $donation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Donations/DonationShow')
            ->where('donation.id', $donation->id)
            ->where('donation.payment.paid_unit_amount', 1234)
            ->where('donation.account.username', 'shown-donor')
            ->where('donation.account.email', 'd****@example.test')
        );
});

it('creates a manual donation and clears the cached donation stats', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::DONATIONS_EDIT->value]);
    Cache::forever(GetAnnualDonationStats::CACHE_KEY, 'stale stats');

    $this->actingAs($manager)
        ->get(route('manage.donations.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Donations/DonationCreate'));

    $this->post(route('manage.donations.store'), [
        'amount' => 19.99,
        'account_id' => null,
        'created_at' => '2026-02-03 04:05:06',
    ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_DONATIONS_INDEX))
        ->assertSessionHas('success', 'Donation created successfully.');

    $this->assertDatabaseHas(Donation::tableName(), [
        'amount' => 1299,
        'account_id' => null,
        'payment_id' => null,
        'created_at' => '2026-02-03 04:05:06',
    ]);
    expect(Cache::has(GetAnnualDonationStats::CACHE_KEY))->toBeFalse();
});

it('creates a manual donation for an account', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::DONATIONS_EDIT->value]);
    $donor = Account::factory()->create();

    $this->actingAs($manager)
        ->post(route('manage.donations.store'), [
            'amount' => 20,
            'account_id' => $donor->id,
            'created_at' => '2026-02-03 04:05:06',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_DONATIONS_INDEX));

    $this->assertDatabaseHas(Donation::tableName(), ['amount' => 1300, 'account_id' => $donor->id]);
});

it('validates a manual donation', function (array $payload, string $field, string $message) {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::DONATIONS_EDIT->value]);

    $this->actingAs($manager)
        ->from(route('manage.donations.create'))
        ->post(route('manage.donations.store'), $payload)
        ->assertRedirect(route('manage.donations.create'))
        ->assertSessionHasErrors([$field => $message]);

    $this->assertDatabaseCount(Donation::tableName(), 0);
})->with([
    'missing amount' => [['created_at' => '2026-02-03'], 'amount', 'The amount field is required.'],
    'zero amount' => [['amount' => 0, 'created_at' => '2026-02-03'], 'amount', 'The amount must be greater than 0.'],
    'fraction of a cent' => [['amount' => 0.001, 'created_at' => '2026-02-03'], 'amount', 'The amount field must have 0-2 decimal places.'],
    'missing date' => [['amount' => 1500], 'created_at', 'The created at field is required.'],
    'unknown account' => [['amount' => 1500, 'account_id' => 999999, 'created_at' => '2026-02-03'], 'account_id', 'The selected account id is invalid.'],
]);

it('updates a donation and clears the cached donation stats', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::DONATIONS_EDIT->value]);
    $donation = Donation::factory()->create(['amount' => 1000, 'account_id' => null]);
    Cache::forever(GetAnnualDonationStats::CACHE_KEY, 'stale stats');

    $this->actingAs($manager)
        ->put(route('manage.donations.update', $donation), [
            'amount' => 50,
            'account_id' => null,
            'created_at' => '2026-02-03 04:05:06',
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_DONATIONS_SHOW, $donation))
        ->assertSessionHas('success', 'Donation updated successfully.');

    $this->assertDatabaseHas(Donation::tableName(), [
        'id' => $donation->id,
        'amount' => 3250,
        'created_at' => '2026-02-03 04:05:06',
    ]);
    expect(Cache::has(GetAnnualDonationStats::CACHE_KEY))->toBeFalse();
});

it('deletes a donation and clears the cached donation stats', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::DONATIONS_EDIT->value]);
    $donation = Donation::factory()->create();
    Cache::forever(GetAnnualDonationStats::CACHE_KEY, 'stale stats');

    $this->actingAs($manager)
        ->delete(route('manage.donations.destroy', $donation))
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_DONATIONS_INDEX))
        ->assertSessionHas('success', 'Donation deleted successfully.');

    $this->assertModelMissing($donation);
    expect(Cache::has(GetAnnualDonationStats::CACHE_KEY))->toBeFalse();
});

it('refuses to delete a donation that has perks', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::DONATIONS_EDIT->value]);
    $account = Account::factory()->create();
    $donation = Donation::factory()->for($account)->create();
    $perk = DonationPerk::factory()->for($account)->for($donation)->create();

    $this->actingAs($manager)
        ->from(route(RoutesWebAdmin::MANAGE_DONATIONS_SHOW, $donation))
        ->delete(route('manage.donations.destroy', $donation))
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_DONATIONS_SHOW, $donation))
        ->assertSessionHasErrors(['donation' => 'This donation has perks. Delete its perks before deleting the donation.']);

    $this->assertModelExists($donation);
    $this->assertModelExists($perk);
});

it('does not allow a view-only manager to change donations', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::DONATIONS_VIEW->value]);
    $donation = Donation::factory()->create(['amount' => 1000]);
    $validDonation = ['amount' => 2000, 'created_at' => '2026-02-03 04:05:06'];

    $this->actingAs($manager)->get(route('manage.donations.create'))->assertForbidden();
    $this->post(route('manage.donations.store'), $validDonation)->assertForbidden();
    $this->get(route(RoutesWebAdmin::MANAGE_DONATIONS_EDIT, $donation))->assertForbidden();
    $this->put(route('manage.donations.update', $donation), $validDonation)->assertForbidden();
    $this->delete(route('manage.donations.destroy', $donation))->assertForbidden();

    $this->assertDatabaseCount(Donation::tableName(), 1);
    $this->assertDatabaseHas(Donation::tableName(), ['id' => $donation->id, 'amount' => 1000]);
});

it('does not show donations to a manager without the donations permission', function () {
    $manager = $this->createStaffAccountWithPermissions([]);
    $donation = Donation::factory()->create();

    $this->actingAs($manager)->get(route(RoutesWebAdmin::MANAGE_DONATIONS_INDEX))->assertForbidden();
    $this->get(route(RoutesWebAdmin::MANAGE_DONATIONS_SHOW, $donation))->assertForbidden();
});

it('hides donor emails from managers without email permission', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::DONATIONS_VIEW->value]);
    $donor = Account::factory()->create(['email' => 'private-donor@example.test']);
    $donation = Donation::factory()->for($donor)->create();
    DonationPerk::factory()->for($donor)->for($donation)->create();

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_DONATIONS_INDEX))
        ->assertOk()
        ->assertJsonPath('data.0.id', $donation->id)
        ->assertDontSee('private-donor@example.test');
    $this->get(route(RoutesWebAdmin::MANAGE_DONATIONS_SHOW, $donation))
        ->assertOk()
        ->assertDontSee('private-donor@example.test');
});

it('keeps the amount of a donation when only its date changes', function (int $usdCents) {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::DONATIONS_EDIT->value]);
    $donation = Donation::factory()->create(['amount' => $usdCents]);
    $shownAmount = $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_DONATIONS_EDIT, $donation))
        ->inertiaProps('donation.amount_aud');

    $this->put(route('manage.donations.update', $donation), ['amount' => $shownAmount, 'created_at' => '2026-02-03 04:05:06'])
        ->assertSessionHasNoErrors();

    expect($donation->refresh()->amount)->toBe($usdCents);
})->with([1, 500, 1234, 9999]);
