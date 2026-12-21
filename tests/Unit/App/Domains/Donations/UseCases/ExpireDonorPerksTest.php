<?php

use App\Core\Domains\Discord\Jobs\SyncDiscordRoleJob;
use App\Domains\Donations\Notifications\DonationEndedNotification;
use App\Domains\Donations\UseCases\ExpireDonorPerks;
use App\Models\Account;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\ExternalAccount;
use App\Models\Role;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->donorRole = Role::factory()->donor()->create();
    $this->account = Account::factory()->create();
    $this->account->roles()->attach($this->donorRole);
    $this->useCase = app(ExpireDonorPerks::class);

    $this->perkExpiringAt = fn (?string $expiresAt, ?Account $account = null) => DonationPerk::factory()
        ->for($account ?? $this->account)
        ->for(Donation::factory()->for($account ?? $this->account))
        ->create(['expires_at' => $expiresAt]);

    Notification::fake();
    $this->travelTo('2026-05-10 12:00:00');
});

it('does not deactivate a perk that has not expired', function () {
    $perk = ($this->perkExpiringAt)('2026-05-11 12:00:00');

    $this->useCase->execute();

    expect($perk->refresh()->is_active)->toBeTrue();
    expect($this->account->roles()->whereKey($this->donorRole->id)->exists())->toBeTrue();
    Notification::assertNothingSent();
});

it('keeps an expired perk active during the 12 hour grace period', function (string $expiresAt) {
    $perk = ($this->perkExpiringAt)($expiresAt);

    $this->useCase->execute();

    expect($perk->refresh()->is_active)->toBeTrue();
    Notification::assertNothingSent();
})->with([
    'expired a minute ago' => '2026-05-10 11:59:00',
    'expired 11 hours 59 minutes ago' => '2026-05-10 00:01:00',
]);

it('deactivates a perk once the grace period has passed', function (string $expiresAt) {
    $perk = ($this->perkExpiringAt)($expiresAt);

    $this->useCase->execute();

    expect($perk->refresh()->is_active)->toBeFalse();
})->with([
    'expired exactly 12 hours ago' => '2026-05-10 00:00:00',
    'expired 12 hours and a minute ago' => '2026-05-09 23:59:00',
    'expired months ago' => '2026-01-01 00:00:00',
]);

it('removes the donor role, syncs Discord and notifies the donor when their last perk expires', function () {
    Bus::fake([SyncDiscordRoleJob::class]);
    $externalAccount = ExternalAccount::factory()->for($this->account)->create([
        'provider' => ExternalAccount::PROVIDER_DISCORD,
    ]);
    ($this->perkExpiringAt)('2026-05-08 12:00:00');

    $this->useCase->execute();

    $this->assertDatabaseMissing('roles_accounts', [
        'account_id' => $this->account->id,
        'role_id' => $this->donorRole->id,
    ]);
    Notification::assertSentToTimes($this->account, DonationEndedNotification::class, 1);
    Bus::assertDispatched(
        SyncDiscordRoleJob::class,
        fn (SyncDiscordRoleJob $job): bool => $job->discordUserId === $externalAccount->provider_user_id,
    );
});

it('keeps the donor role and sends nothing while the donor has another active perk', function () {
    $expiredPerk = ($this->perkExpiringAt)('2026-05-08 12:00:00');
    ($this->perkExpiringAt)('2026-05-12 12:00:00');

    $this->useCase->execute();

    expect($expiredPerk->refresh()->is_active)->toBeFalse();
    $this->assertDatabaseHas('roles_accounts', [
        'account_id' => $this->account->id,
        'role_id' => $this->donorRole->id,
    ]);
    Notification::assertNothingSent();
});

it('keeps the donor role while another perk is still valid', function (?string $otherPerkExpiresAt) {
    $expiredPerk = ($this->perkExpiringAt)('2026-05-08 12:00:00');
    ($this->perkExpiringAt)($otherPerkExpiresAt);

    $this->useCase->execute();

    expect($expiredPerk->refresh()->is_active)->toBeFalse();
    $this->assertDatabaseHas('roles_accounts', [
        'account_id' => $this->account->id,
        'role_id' => $this->donorRole->id,
    ]);
    Notification::assertNothingSent();
})->with([
    'ends later today' => ['2026-05-10 20:00:00'],
    'ended earlier today but still in its grace period' => ['2026-05-10 06:00:00'],
    'never expires' => [null],
]);

it('notifies a donor once when several of their perks expire together', function () {
    $firstPerk = ($this->perkExpiringAt)('2026-05-08 12:00:00');
    $secondPerk = ($this->perkExpiringAt)('2026-05-01 12:00:00');

    $this->useCase->execute();

    expect($firstPerk->refresh()->is_active)->toBeFalse()
        ->and($secondPerk->refresh()->is_active)->toBeFalse();
    Notification::assertSentToTimes($this->account, DonationEndedNotification::class, 1);
});

it('only removes the donor role from accounts whose perks expired', function () {
    $otherDonor = Account::factory()->create();
    $otherDonor->roles()->attach($this->donorRole);
    ($this->perkExpiringAt)('2026-06-01 12:00:00', $otherDonor);
    ($this->perkExpiringAt)('2026-05-08 12:00:00');

    $this->useCase->execute();

    $this->assertDatabaseHas('roles_accounts', ['account_id' => $otherDonor->id, 'role_id' => $this->donorRole->id]);
    $this->assertDatabaseMissing('roles_accounts', ['account_id' => $this->account->id, 'role_id' => $this->donorRole->id]);
    Notification::assertNothingSentTo($otherDonor);
});

it('ignores perks that are already inactive or never expire', function () {
    DonationPerk::factory()
        ->for($this->account)
        ->for(Donation::factory()->for($this->account))
        ->inactive()
        ->create(['expires_at' => '2026-05-01 12:00:00']);
    $permanentPerk = ($this->perkExpiringAt)(null);

    $this->useCase->execute();

    expect($permanentPerk->refresh()->is_active)->toBeTrue();
    $this->assertDatabaseHas('roles_accounts', ['account_id' => $this->account->id, 'role_id' => $this->donorRole->id]);
    Notification::assertNothingSent();
});

it('does nothing without a donor role when no perk has expired', function () {
    $this->donorRole->update(['name' => 'former-donor']);

    $this->useCase->execute();

    Notification::assertNothingSent();
});

it('fails without changing any perk when the donor role is missing', function () {
    $perk = ($this->perkExpiringAt)('2026-05-08 12:00:00');
    $this->donorRole->update(['name' => 'former-donor']);

    expect(fn () => $this->useCase->execute())->toThrow(RuntimeException::class, 'Could not find donor role');

    expect($perk->refresh()->is_active)->toBeTrue();
    Notification::assertNothingSent();
});

it('tags expiry audits and restores console auditing configuration', function () {
    config(['audit.console' => false]);
    $perk = ($this->perkExpiringAt)('2026-05-08 12:00:00');

    $this->useCase->execute();

    expect($perk->audits()->where('event', 'updated')->firstOrFail()->tags)
        ->toBe('Perk Expiry');
    expect($this->account->audits()->where('event', 'detach')->firstOrFail()->tags)
        ->toBe('Perk Expiry');
    expect(config('audit.console'))->toBeFalse();
});
