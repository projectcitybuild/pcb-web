<?php

use App\Domains\Perks\Data\PerkGrantSource;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Payment;
use App\Models\PerkGrant;
use App\Models\StripeProduct;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    $this->payment = Payment::factory()
        ->for(Account::factory())
        ->product(StripeProduct::factory()->shop()->create(['name' => 'Night pack']))
        ->create(['paid_unit_amount' => 500, 'paid_currency' => 'usd', 'unit_quantity' => 1, 'refunded_amount' => 200]);
    $this->grant = PerkGrant::factory()->for($this->payment->account)->create([
        'source' => PerkGrantSource::PAYMENT,
        'payment_id' => $this->payment->id,
    ]);
});

it('lists shop purchases without donations', function () {
    Payment::factory()->product(StripeProduct::factory()->create())->create();
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::SHOP_VIEW->value]);

    $this->actingAs($viewer)
        ->getJson(route(RoutesWebAdmin::MANAGE_PURCHASES_INDEX))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonFragment([
            'id' => $this->payment->id,
            'product_name' => 'Night pack',
            'amount_paid' => '$5.00',
            'amount_refunded' => '$2.00',
            'payment_status' => 'partially_refunded',
            'perk_status' => 'granted',
        ]);
});

it('lets staff revoke the perks of a purchase', function () {
    config(['audit.console' => true]);
    $editor = $this->createStaffAccountWithPermissions([WebManagePermission::SHOP_EDIT->value]);

    $this->actingAs($editor)
        ->post(route(RoutesWebAdmin::MANAGE_PURCHASES_REVOKE, $this->payment))
        ->assertRedirect();

    expect($this->grant->fresh()->revoke_reason)->toBe('Revoked by staff')
        ->and($this->grant->audits()->where('event', 'updated')->sole()->user_id)->toBe($editor->id);
});

it('forbids viewers from revoking a purchase', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::SHOP_VIEW->value]);

    $this->actingAs($viewer)
        ->post(route(RoutesWebAdmin::MANAGE_PURCHASES_REVOKE, $this->payment))
        ->assertForbidden();

    expect($this->grant->fresh()->revoked_at)->toBeNull();
});
