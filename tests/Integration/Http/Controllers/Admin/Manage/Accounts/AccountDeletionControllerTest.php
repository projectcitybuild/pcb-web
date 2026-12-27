<?php

use App\Domains\AccountDeletion\UseCases\RequestAccountDeletion;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\AccountDeletion;
use App\Models\Audit;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use App\Models\SecurityAlert;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\Support\FakesStripeBilling;
use Tests\Support\FakeStripeHttpClient;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class, FakesStripeBilling::class);

beforeEach(function () {
    Bus::fake();
    Notification::fake();
    $this->stripe = FakeStripeHttpClient::install();
});

afterEach(function () {
    FakeStripeHttpClient::uninstall();
});

function deleter(): Account
{
    return test()->createStaffAccountWithPermissions([
        WebManagePermission::ACCOUNTS_VIEW->value,
        WebManagePermission::ACCOUNTS_DELETE->value,
    ]);
}

function bannedAccount(): Account
{
    $account = Account::factory()->create(['stripe_id' => null]);
    $player = MinecraftPlayer::factory()->for($account)->create();
    GamePlayerBan::factory()->bannedPlayer($player)->bannedByConsole()->create(['created_at' => now()]);

    return $account;
}

it('gives a staff deletion the grace period and raises no alert', function () {
    $staff = deleter();
    $account = bannedAccount();

    $this->actingAs($staff)
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_DESTROY, $account))
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account));

    $deletion = AccountDeletion::sole();
    expect($account->fresh()->isDeleted())->toBeTrue()
        ->and($deletion->scrubbed_at)->toBeNull()
        ->and($deletion->requested_by_account_id)->toBe($staff->id)
        ->and(SecurityAlert::count())->toBe(0);
    $this->assertAuthenticatedAs($staff);
});

it('scrubs straight away when staff choose to', function () {
    $account = Account::factory()->create(['stripe_id' => null]);

    $this->actingAs(deleter())
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_DESTROY, $account), ['scrub_immediately' => true]);

    expect(AccountDeletion::sole()->scrubbed_at)->not->toBeNull();
});

it('cancels subscriptions, as the owner no longer can', function () {
    $account = Account::factory()->create(['stripe_id' => 'cus_existing']);
    $this->fakeBilling($this->stripe, subscriptions: [['id' => 'sub_1', 'status' => 'active', 'cancel_at_period_end' => false]]);
    $this->stripe->respond('delete', '/v1/subscriptions/sub_1', ['id' => 'sub_1', 'status' => 'canceled']);

    $this->actingAs(deleter())->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_DESTROY, $account));

    expect($this->stripe->requestsTo('delete', '/v1/subscriptions/sub_1'))->toHaveCount(1)
        ->and($account->fresh()->isDeleted())->toBeTrue();
});

it('restores the account and its players when cancelled', function () {
    $account = Account::factory()->create(['email' => 'person@example.com', 'username' => 'person', 'stripe_id' => null]);
    $player = MinecraftPlayer::factory()->for($account)->create();
    app(RequestAccountDeletion::class)->execute($account);
    Account::factory()->create(['username' => 'person']);

    $this->actingAs(deleter())
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_DELETION_CANCEL, $account))
        ->assertSessionHasNoErrors();

    expect($account->fresh()->email)->toBe('person@example.com')
        ->and($account->fresh()->username)->toBe('person_1')
        ->and($account->fresh()->isDeleted())->toBeFalse()
        ->and($player->fresh()->account_id)->toBe($account->id)
        ->and(AccountDeletion::count())->toBe(0);
});

it('restores an account that never had a username', function () {
    $account = Account::factory()->create(['username' => null, 'stripe_id' => null]);
    app(RequestAccountDeletion::class)->execute($account);

    $this->actingAs(deleter())
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_DELETION_CANCEL, $account))
        ->assertSessionHasNoErrors();

    expect($account->fresh()->isDeleted())->toBeFalse()
        ->and($account->fresh()->username)->toBeNull();
});

it('cannot cancel once the grace period has ended', function () {
    $account = Account::factory()->create(['stripe_id' => null]);
    app(RequestAccountDeletion::class)->execute($account);

    $this->travel(14)->days();
    $this->actingAs(deleter())
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_DELETION_CANCEL, $account))
        ->assertSessionHasErrors('error');

    expect($account->fresh()->isDeleted())->toBeTrue();
});

it('forbids deletion actions without the permission for them', function (string $method, RoutesWebAdmin $route) {
    $staff = $this->createStaffAccountWithPermissions([
        WebManagePermission::ACCOUNTS_VIEW->value,
        WebManagePermission::ACCOUNTS_EDIT->value,
    ]);
    $account = Account::factory()->create(['stripe_id' => null]);

    $this->actingAs($staff)->{$method}(route($route, $account))->assertForbidden();

    expect($account->fresh()->isDeleted())->toBeFalse();
})->with([
    'delete' => ['delete', RoutesWebAdmin::MANAGE_ACCOUNTS_DESTROY],
    'cancel' => ['delete', RoutesWebAdmin::MANAGE_ACCOUNTS_DELETION_CANCEL],
    'view archive' => ['get', RoutesWebAdmin::MANAGE_ACCOUNTS_DELETION_ARCHIVE],
]);

it('forbids a non-admin from deleting a staff member', function (string $staffAccount) {
    $staff = $this->{$staffAccount}();

    $this->actingAs(deleter())
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_DESTROY, $staff))
        ->assertForbidden();

    expect($staff->fresh()->isDeleted())->toBeFalse();
})->with(['administrator' => 'adminAccount', 'other staff' => 'staffAccount']);

it('forbids a non-admin from cancelling the deletion of a staff member', function (string $staffAccount) {
    $staff = $this->{$staffAccount}();
    app(RequestAccountDeletion::class)->execute($staff);

    $this->actingAs(deleter())
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_DELETION_CANCEL, $staff))
        ->assertForbidden();

    expect($staff->fresh()->isDeleted())->toBeTrue();
})->with(['administrator' => 'adminAccount', 'other staff' => 'staffAccount']);

it('forbids deleting your own account from the admin panel', function () {
    $administrator = $this->adminAccount();

    $this->actingAs($administrator)
        ->delete(route(RoutesWebAdmin::MANAGE_ACCOUNTS_DESTROY, $administrator))
        ->assertForbidden();

    expect($administrator->fresh()->isDeleted())->toBeFalse();
});

it('records who views an archive', function () {
    config(['audit.console' => true]);
    $account = Account::factory()->create(['stripe_id' => null]);
    app(RequestAccountDeletion::class)->execute($account);
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW_ARCHIVE->value]);

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_DELETION_ARCHIVE, $account))
        ->assertOk();

    expect(Audit::where('event', 'deletion-archive-viewed')->sole()->user_id)->toBe($staff->id);
});

it('shows staff who can delete the score and what will follow', function () {
    $account = bannedAccount();

    $this->actingAs(deleter())
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('deletion.risk_level', 'high')
            ->where('deletion.risk_score', 50)
            ->where('deletion.outcomes.2', 'An encrypted copy of the details is kept for 3 months after the scrub.'));
});

it('warns staff only about the subscriptions the account has', function (array $subscriptions, ?string $warning) {
    $account = Account::factory()->create(['stripe_id' => 'cus_existing']);
    $this->fakeBilling($this->stripe, subscriptions: $subscriptions);

    $this->actingAs(deleter())
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertInertia(fn (AssertableInertia $page) => $page->where(
            'deletion.subscription_warning',
            fn (?string $shown) => $warning === null ? $shown === null : str_contains((string) $shown, $warning),
        ));
})->with([
    'none' => [[], null],
    'finished' => [[['id' => 'sub_1', 'status' => 'canceled', 'cancel_at_period_end' => false]], null],
    'active' => [[['id' => 'sub_1', 'status' => 'active', 'cancel_at_period_end' => false]], 'active subscription'],
    'cancelled with time left' => [[['id' => 'sub_1', 'status' => 'active', 'cancel_at_period_end' => true]], 'cancelled subscription'],
]);

it('tells staff when a verified email address belonged to a deleted account', function () {
    $deleted = Account::factory()->create(['email' => 'person@example.com', 'stripe_id' => null]);
    app(RequestAccountDeletion::class)->execute($deleted, staff: $this->adminAccount(), scrubImmediately: true);
    $returned = Account::factory()->create(['email' => 'person@example.com']);

    $this->actingAs(deleter())
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $returned))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('deletion.email_match', 'This email address belonged to a deleted account (low risk).'));
});
