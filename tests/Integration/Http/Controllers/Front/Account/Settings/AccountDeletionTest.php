<?php

namespace Tests\Integration\Http\Controllers\Front\Account\Settings;

use App\Domains\AccountDeletion\Data\DeletionRiskLevel;
use App\Domains\AccountDeletion\Notifications\AccountDeletionRequestedNotification;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountData;
use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\AccountDeletion;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use App\Models\PasswordReset;
use App\Models\SecurityAlert;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Support\FakesStripeBilling;
use Tests\Support\FakeStripeHttpClient;

uses(FakesStripeBilling::class);

beforeEach(function () {
    Bus::fake();
    Notification::fake();
    $this->stripe = FakeStripeHttpClient::install();
});

afterEach(function () {
    FakeStripeHttpClient::uninstall();
});

function deletableAccount(array $attributes = []): Account
{
    return Account::factory()->passwordHashed('current_password_1')->create([
        'email' => 'person@example.com',
        'username' => 'person',
        'stripe_id' => null,
        ...$attributes,
    ]);
}

function requestDeletion(Account $account, string $password = 'current_password_1')
{
    return test()->actingAs($account)
        ->delete(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DELETE_CONFIRM), ['password' => $password]);
}

it('does not delete the account without the current password', function (string $password) {
    $account = deletableAccount();

    requestDeletion($account, $password)->assertSessionHasErrors('password');

    expect($account->fresh()->email)->toBe('person@example.com');
})->with(['', 'wrong_password_1']);

it('locks the account, unlinks its players and signs out', function () {
    $account = deletableAccount();
    $player = MinecraftPlayer::factory()->for($account)->create();
    PasswordReset::factory()->create(['account_id' => $account->id]);

    requestDeletion($account)->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);

    $this->assertGuest();
    $account->refresh();
    expect($account->email)->toBe(Account::DELETED_NAME)
        ->and($account->username)->toBe(Account::DELETED_NAME)
        ->and($account->isDeleted())->toBeTrue()
        ->and($account->routeNotificationForMail())->toBeNull()
        ->and($player->fresh()->account_id)->toBeNull()
        ->and(PasswordReset::count())->toBe(0);
});

it('keeps the original details encrypted and tells the owner when they will be removed', function () {
    $this->freezeSecond();
    $account = deletableAccount();

    requestDeletion($account);

    $deletion = AccountDeletion::sole();
    expect($deletion->archive['email'])->toBe('person@example.com')
        ->and($deletion->scrub_due_at->equalTo(now()->addDays(14)))->toBeTrue()
        ->and($deletion->scrubbed_at)->toBeNull()
        ->and(DB::table('account_deletions')->value('archive'))->not->toContain('person@example.com');
    Notification::assertSentTo(
        new AnonymousNotifiable,
        AccountDeletionRequestedNotification::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'person@example.com',
    );
});

it('refuses while the owner still has billing to cancel', function (array $billing) {
    $account = deletableAccount(['stripe_id' => 'cus_existing']);
    $this->fakeBilling($this->stripe, ...$billing);

    requestDeletion($account)->assertSessionHasErrors('error');

    expect($account->fresh()->isDeleted())->toBeFalse();
})->with([
    'active subscription' => [['subscriptions' => [['id' => 'sub_1', 'status' => 'active', 'cancel_at_period_end' => false]]]],
    'overdue subscription' => [['subscriptions' => [['id' => 'sub_1', 'status' => 'past_due', 'cancel_at_period_end' => false]]]],
    'unpaid invoice' => [['invoices' => [['id' => 'in_1', 'status' => 'open']]]],
    'processing payment' => [['intents' => [['id' => 'pi_1', 'status' => 'processing']]]],
]);

it('allows deletion once the owner has cancelled their subscription', function (array $subscription) {
    $account = deletableAccount(['stripe_id' => 'cus_existing']);
    $this->fakeBilling($this->stripe, subscriptions: [$subscription], intents: [['id' => 'pi_1', 'status' => 'requires_payment_method']]);

    requestDeletion($account)->assertSessionHasNoErrors();

    expect($account->fresh()->isDeleted())->toBeTrue();
})->with([
    'ending at the period end' => [['id' => 'sub_1', 'status' => 'active', 'cancel_at_period_end' => true]],
    'ended' => [['id' => 'sub_1', 'status' => 'canceled', 'cancel_at_period_end' => false]],
]);

it('changes nothing when billing cannot be checked', function () {
    $account = deletableAccount(['stripe_id' => 'cus_existing']);
    $this->stripe->respond('get', '/v1/subscriptions', ['error' => ['type' => 'api_error', 'message' => 'Down']], 500);

    requestDeletion($account)->assertSessionHasErrors('error');

    expect($account->fresh()->email)->toBe('person@example.com')
        ->and(AccountDeletion::count())->toBe(0);
});

it('explains what blocks deletion instead of offering it', function () {
    $account = deletableAccount(['stripe_id' => 'cus_existing']);
    $this->fakeBilling($this->stripe, subscriptions: [['id' => 'sub_1', 'status' => 'active', 'cancel_at_period_end' => false]]);

    $this->actingAs($account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DELETE))
        ->assertOk()
        ->assertSee('You have an active subscription')
        ->assertDontSee('name="password"', escape: false);
});

it('raises an alert when a high risk account asks to be deleted, without personal details', function () {
    $account = deletableAccount(['last_login_ip' => '203.0.113.1']);
    $player = MinecraftPlayer::factory()->for($account)->create();
    GamePlayerBan::factory()->bannedPlayer($player)->bannedByConsole()->create(['created_at' => now()]);

    requestDeletion($account);

    $alert = SecurityAlert::sole();
    expect($alert->player_name)->toBe($player->alias)
        ->and($alert->evidence['account_id'])->toBe($account->id)
        ->and($alert->toJson())->not->toContain('person@example.com', '203.0.113.1')
        ->and(AccountDeletion::sole()->risk_level)->toBe(DeletionRiskLevel::HIGH);
});

it('raises no alert for a low risk account', function () {
    requestDeletion(deletableAccount());

    expect(SecurityAlert::count())->toBe(0);
});

it('does not accept the placeholder email address as a login', function () {
    deletableAccount(['email' => Account::DELETED_NAME, 'deleted_at' => null])->forceFill(['deleted_at' => now()])->save();

    $this->post(route(RoutesWebFront::FRONT_LOGIN_SUBMIT), ['email' => Account::DELETED_NAME, 'password' => 'current_password_1']);

    $this->assertGuest();
});

it('keeps the email address reserved while the deletion can still be cancelled', function () {
    requestDeletion(deletableAccount());

    $this->actingAs(Account::factory()->create())
        ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL_VERIFY), ['email' => 'Person@example.com'])
        ->assertSessionHasErrors('email');
});

it('signs out sessions that were already open', function () {
    $account = Account::factory()->create();
    $account->forceFill(['deleted_at' => now()])->save();

    $this->actingAs($account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE))
        ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);

    $this->assertGuest();
});

it('does not let staff change a deleted account', function () {
    $account = Account::factory()->create();
    $account->forceFill(['deleted_at' => now()])->save();

    $this->actingAs($this->adminAccount())
        ->put(route(RoutesWebAdmin::MANAGE_ACCOUNTS_ROLES_UPDATE, $account), ['role_ids' => []])
        ->assertForbidden();
});

it('shows staff without email access the deleted placeholder unredacted', function () {
    $account = Account::factory()->create(['email' => Account::DELETED_NAME])->fresh();

    expect(AdminAccountData::fromModel($account, canViewEmail: false)->email)->toBe(Account::DELETED_NAME);
});
