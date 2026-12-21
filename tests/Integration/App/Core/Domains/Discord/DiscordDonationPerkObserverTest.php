<?php

use App\Core\Domains\Discord\Jobs\SyncDiscordRoleJob;
use App\Models\Account;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\DonationTier;
use App\Models\ExternalAccount;
use App\Models\Role;
use Illuminate\Support\Facades\Queue;

function donationPerkForDiscordSync(Account $account): DonationPerk
{
    return DonationPerk::factory()
        ->for($account)
        ->for(DonationTier::factory()->for(Role::factory()))
        ->for(Donation::factory()->for($account))
        ->create();
}

it('queues a role sync when a perk is granted to a linked account', function () {
    $account = Account::factory()->create();
    ExternalAccount::factory()->for($account)->create(['provider_user_id' => '123456789012345678']);
    Queue::fake([SyncDiscordRoleJob::class]);

    donationPerkForDiscordSync($account);

    Queue::assertPushed(SyncDiscordRoleJob::class, fn (SyncDiscordRoleJob $job): bool => $job->discordUserId === '123456789012345678');
});

it('queues nothing when a perk is granted to an account without Discord', function () {
    $account = Account::factory()->create();
    Queue::fake([SyncDiscordRoleJob::class]);

    donationPerkForDiscordSync($account);

    Queue::assertNothingPushed();
});

it('queues a role sync when a perk changes', function () {
    $account = Account::factory()->create();
    $perk = donationPerkForDiscordSync($account);
    ExternalAccount::factory()->for($account)->create(['provider_user_id' => '123456789012345678']);
    Queue::fake([SyncDiscordRoleJob::class]);

    $perk->update(['is_active' => false]);

    Queue::assertPushed(SyncDiscordRoleJob::class, fn (SyncDiscordRoleJob $job): bool => $job->discordUserId === '123456789012345678');
});

it('queues role syncs for both the previous and new account when a perk is reassigned', function () {
    $previousAccount = Account::factory()->create();
    $newAccount = Account::factory()->create();
    $perk = donationPerkForDiscordSync($previousAccount);
    ExternalAccount::factory()->for($previousAccount)->create(['provider_user_id' => '123456789012345678']);
    ExternalAccount::factory()->for($newAccount)->create(['provider_user_id' => '234567890123456789']);
    Queue::fake([SyncDiscordRoleJob::class]);

    $perk->update(['account_id' => $newAccount->id]);

    $queuedDiscordUserIds = Queue::pushed(SyncDiscordRoleJob::class)
        ->map(fn (SyncDiscordRoleJob $job): string => $job->discordUserId)
        ->sort()
        ->values()
        ->all();
    expect($queuedDiscordUserIds)->toBe(['123456789012345678', '234567890123456789']);
});

it('queues a role sync when a perk is deleted', function () {
    $account = Account::factory()->create();
    $perk = donationPerkForDiscordSync($account);
    ExternalAccount::factory()->for($account)->create(['provider_user_id' => '123456789012345678']);
    Queue::fake([SyncDiscordRoleJob::class]);

    $perk->delete();

    Queue::assertPushed(SyncDiscordRoleJob::class, fn (SyncDiscordRoleJob $job): bool => $job->discordUserId === '123456789012345678');
});
