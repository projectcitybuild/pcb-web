<?php

use App\Domains\Perks\Data\PerkGrantSource;
use App\Domains\Permissions\WebManagePermission;
use App\Domains\Shop\UseCases\CreditCurrencyPayment;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Payment;
use App\Models\PerkGrant;
use App\Models\ShopPurchase;
use App\Models\StripeProduct;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    $this->purchase = ShopPurchase::factory()->create(['price' => 300]);
    $this->grant = PerkGrant::factory()->for($this->purchase->account)->create([
        'source' => PerkGrantSource::PURCHASE,
        'shop_purchase_id' => $this->purchase->id,
    ]);
});

it('lets staff take a purchase back, with or without a refund', function (bool $isRefund, int $balance, string $status) {
    config(['audit.console' => true]);
    $editor = $this->createStaffAccountWithPermissions([WebManagePermission::SHOP_EDIT->value, WebManagePermission::SHOP_VIEW->value]);

    $this->actingAs($editor)
        ->post(route(RoutesWebAdmin::MANAGE_PURCHASES_REVOKE, $this->purchase), ['is_refund' => $isRefund])
        ->assertRedirect();

    expect($this->grant->fresh()->revoked_at)->not->toBeNull()
        ->and($this->grant->audits()->where('event', 'updated')->sole()->user_id)->toBe($editor->id)
        ->and($this->purchase->account->fresh()->currency_balance)->toBe($balance);
    $this->getJson(route(RoutesWebAdmin::MANAGE_PURCHASES_INDEX))->assertJsonPath('data.0.status', $status);
})->with([
    'refund' => [true, 300, 'refunded'],
    'without a refund' => [false, 0, 'revoked'],
]);

it('forbids viewers from revoking a purchase', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::SHOP_VIEW->value]);

    $this->actingAs($viewer)
        ->post(route(RoutesWebAdmin::MANAGE_PURCHASES_REVOKE, $this->purchase), ['is_refund' => true])
        ->assertForbidden();

    expect($this->grant->fresh()->revoked_at)->toBeNull();
});

it('lists payments for currency without donations', function () {
    Payment::factory()->product(StripeProduct::factory()->create())->create();
    $payment = Payment::factory()
        ->for(Account::factory())
        ->product(StripeProduct::factory()->currencyPack()->create(['name' => 'Small pack', 'currency_amount' => 450]))
        ->create(['paid_unit_amount' => 500, 'paid_currency' => 'usd', 'unit_quantity' => 1, 'refunded_amount' => 200]);
    app(CreditCurrencyPayment::class)->execute($payment);

    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::SHOP_VIEW->value]))
        ->getJson(route(RoutesWebAdmin::MANAGE_CURRENCY_PAYMENTS_INDEX))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonFragment([
            'id' => $payment->id,
            'product_name' => 'Small pack',
            'currency_amount' => 450,
            'amount_paid' => '$5.00',
            'amount_refunded' => '$2.00',
            'payment_status' => 'partially_refunded',
            'currency_status' => 'credited',
        ]);
});
