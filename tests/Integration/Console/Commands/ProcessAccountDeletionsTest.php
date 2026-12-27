<?php

use App\Domains\AccountDeletion\Data\DeletionRiskLevel;
use App\Domains\AccountDeletion\Notifications\AccountDeletionCompletedNotification;
use App\Domains\AccountDeletion\Notifications\AccountDeletionRequestedNotification;
use App\Domains\AccountDeletion\UseCases\RequestAccountDeletion;
use App\Domains\MinecraftBuilderRankApplications\Data\ApplicationStatus;
use App\Domains\StaffApplications\Data\StaffApplicationStatus;
use App\Models\Account;
use App\Models\AccountDeletion;
use App\Models\AccountFriendship;
use App\Models\Audit;
use App\Models\BanAppeal;
use App\Models\BuilderRankApplication;
use App\Models\ExternalAccount;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use App\Models\Role;
use App\Models\SecurityAlert;
use App\Models\StaffApplication;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use Tests\Support\FakesStripeBilling;
use Tests\Support\FakeStripeHttpClient;

uses(FakesStripeBilling::class);

beforeEach(function () {
    Bus::fake();
    Notification::fake();
    $this->freezeSecond();
    $this->stripe = FakeStripeHttpClient::install();
});

afterEach(function () {
    FakeStripeHttpClient::uninstall();
});

function pendingDeletion(array $attributes = []): Account
{
    $account = Account::factory()->create(['email' => 'person@example.com', 'stripe_id' => null, ...$attributes]);
    app(RequestAccountDeletion::class)->execute($account);

    return $account;
}

function process(): void
{
    test()->artisan('account-deletions:process');
}

it('scrubs only once the grace period has ended', function () {
    $account = pendingDeletion();

    $this->travelTo(now()->addDays(14)->subSecond());
    process();
    expect(AccountDeletion::sole()->scrubbed_at)->toBeNull();

    $this->travelTo(now()->addSecond());
    process();
    expect(AccountDeletion::sole()->scrubbed_at)->not->toBeNull()
        ->and($account->fresh()->last_login_ip)->toBeNull();
});

it('emails the old address once, when the grace period ends in a scrub', function () {
    pendingDeletion();

    $this->travel(14)->days();
    process();
    process();

    Notification::assertSentOnDemandTimes(AccountDeletionCompletedNotification::class, 1);
    Notification::assertSentOnDemand(
        AccountDeletionCompletedNotification::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'person@example.com',
    );
});

it('sends only the final email for an immediate deletion', function () {
    $account = Account::factory()->create(['email' => 'person@example.com', 'stripe_id' => null]);

    app(RequestAccountDeletion::class)->execute($account, staff: Account::factory()->create(), scrubImmediately: true);

    Notification::assertSentOnDemandTimes(AccountDeletionCompletedNotification::class, 1);
    Notification::assertSentOnDemandTimes(AccountDeletionRequestedNotification::class, 0);
});

it('removes connections, roles and what the person sent in', function () {
    $account = Account::factory()->create(['email' => 'person@example.com', 'stripe_id' => null]);
    ExternalAccount::factory()->create(['account_id' => $account->id]);
    $account->roles()->attach(Role::factory()->create());
    AccountFriendship::factory()->create(['friend_account_id' => $account->id]);
    $builder = BuilderRankApplication::factory()->create(['account_id' => $account->id, 'status' => ApplicationStatus::PENDING]);
    $staff = StaffApplication::factory()->create(['account_id' => $account->id]);
    $guestAppeal = BanAppeal::factory()->create(['account_id' => null, 'email' => 'person@example.com']);
    app(RequestAccountDeletion::class)->execute($account);

    $this->travel(14)->days();
    process();

    expect($account->externalAccounts()->count())->toBe(0)
        ->and($account->roles()->count())->toBe(0)
        ->and(AccountFriendship::count())->toBe(0)
        ->and($builder->fresh()->status)->toBe(ApplicationStatus::DENIED)
        ->and($staff->fresh()->status)->toBe(StaffApplicationStatus::DENIED)
        ->and($staff->fresh()->real_name)->toBe(Account::DELETED_NAME)
        ->and($guestAppeal->fresh()->email)->toBe(Account::DELETED_NAME);
});

it('leaves guest appeals and keeps no hash when the address was never verified', function () {
    $guestAppeal = BanAppeal::factory()->create(['account_id' => null, 'email' => 'person@example.com']);
    pendingDeletion(['activated' => false]);

    $this->travel(14)->days();
    process();

    expect($guestAppeal->fresh()->email)->toBe('person@example.com')
        ->and(AccountDeletion::sole()->email_hash)->toBeNull();
});

it('removes personal details from the audit history', function () {
    config(['audit.console' => true]);
    $account = Account::factory()->create(['email' => 'person@example.com', 'username' => 'person', 'stripe_id' => null]);
    $account->update(['username' => 'renamed']);
    app(RequestAccountDeletion::class)->execute($account);

    $this->travel(14)->days();
    process();

    $audits = Audit::where('auditable_type', $account->getMorphClass())->where('auditable_id', $account->id)->get();
    expect($audits)->not->toBeEmpty()
        ->and($audits->toJson())->not->toContain('person@example.com', 'renamed');
});

it('removes personal details from the audit history of what the person sent in', function () {
    config(['audit.console' => true]);
    $account = Account::factory()->create(['email' => 'person@example.com', 'stripe_id' => null]);
    $guestAppeal = BanAppeal::factory()->create(['account_id' => null, 'email' => 'person@example.com']);
    $otherAppeal = BanAppeal::factory()->create(['account_id' => null, 'email' => 'other@example.com']);
    $application = BuilderRankApplication::factory()->create(['account_id' => $account->id, 'additional_notes' => 'My name is Alex']);
    Audit::query()->update(['ip_address' => '203.0.113.10']);
    app(RequestAccountDeletion::class)->execute($account);

    $this->travel(14)->days();
    process();

    $auditOf = fn (Model $model): Audit => Audit::where('auditable_type', $model->getMorphClass())
        ->where('auditable_id', $model->getKey())
        ->where('event', 'created')
        ->sole();
    expect($auditOf($guestAppeal)->new_values['email'])->toBe(Account::DELETED_NAME)
        ->and($auditOf($guestAppeal)->ip_address)->toBeNull()
        ->and($auditOf($application)->new_values['additional_notes'])->toBe(Account::DELETED_NAME)
        ->and($auditOf($otherAppeal)->new_values['email'])->toBe('other@example.com')
        ->and($auditOf($otherAppeal)->ip_address)->toBe('203.0.113.10');
});

it('keeps records for longer when the account is high risk', function (bool $isBanned, string $archiveFor, string $hashFor) {
    $account = Account::factory()->create(['stripe_id' => null]);
    if ($isBanned) {
        $player = MinecraftPlayer::factory()->for($account)->create();
        GamePlayerBan::factory()->bannedPlayer($player)->bannedByConsole()->create(['created_at' => now()]);
    }
    app(RequestAccountDeletion::class)->execute($account);

    $this->travel(14)->days();
    process();

    $deletion = AccountDeletion::sole();
    expect($deletion->archive_expires_at->equalTo(now()->add($archiveFor)))->toBeTrue()
        ->and($deletion->hash_expires_at->equalTo(now()->add($hashFor)))->toBeTrue();
})->with([
    'low' => [false, '3 weeks', '12 months'],
    'high' => [true, '3 months', '24 months'],
]);

it('raises the risk for something that came up during the grace period, without an alert', function () {
    $account = Account::factory()->create(['stripe_id' => null]);
    $player = MinecraftPlayer::factory()->for($account)->create();
    app(RequestAccountDeletion::class)->execute($account);
    GamePlayerBan::factory()->bannedPlayer($player)->bannedByConsole()->create(['created_at' => now()]);

    $this->travel(14)->days();
    process();

    expect(AccountDeletion::sole()->risk_level)->toBe(DeletionRiskLevel::HIGH)
        ->and(SecurityAlert::count())->toBe(0);
});

it('erases the archive, then the hash, as each expires', function () {
    pendingDeletion();
    $this->travel(14)->days();
    process();
    $deletion = AccountDeletion::sole();

    $this->travelTo($deletion->archive_expires_at->copy()->subSecond());
    process();
    expect($deletion->fresh()->archive)->not->toBeNull();

    $this->travelTo($deletion->archive_expires_at);
    process();
    expect($deletion->fresh()->archive)->toBeNull()
        ->and($deletion->fresh()->account_id)->toBeNull()
        ->and($deletion->fresh()->email_hash)->not->toBeNull();

    $this->travelTo($deletion->hash_expires_at->copy()->subSecond());
    process();
    expect($deletion->fresh())->not->toBeNull();

    $this->travelTo($deletion->hash_expires_at);
    process();
    expect($deletion->fresh())->toBeNull();
});

it('retries a failed scrub later without holding up other accounts', function () {
    $this->fakeBilling($this->stripe);
    $failing = pendingDeletion(['stripe_id' => 'cus_down']);
    $other = pendingDeletion(['email' => 'other@example.com']);
    $this->stripe->respond('delete', '/v1/customers/cus_down', ['error' => ['type' => 'api_error', 'message' => 'Down']], 500);

    $this->travel(14)->days();
    process();

    expect($failing->deletion->fresh()->scrubbed_at)->toBeNull()
        ->and($failing->fresh()->stripe_id)->toBe('cus_down')
        ->and($other->deletion->fresh()->scrubbed_at)->not->toBeNull();

    $this->stripe->respond('delete', '/v1/customers/cus_down', [
        'error' => ['type' => 'invalid_request_error', 'code' => 'resource_missing', 'message' => 'No such customer'],
    ], 404);
    process();

    expect($failing->deletion->fresh()->scrubbed_at)->not->toBeNull()
        ->and($failing->fresh()->stripe_id)->toBeNull();
});
