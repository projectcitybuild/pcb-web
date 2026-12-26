<?php

use App\Core\Data\JobQueue;
use App\Core\Domains\Discord\DiscordRoleSyncDispatcher;
use App\Core\Domains\Discord\Jobs\SyncDiscordRoleJob;
use App\Models\Account;
use App\Models\ExternalAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

it('queues an interactive sync for an account with a linked Discord account', function () {
    $account = Account::factory()->create();
    ExternalAccount::factory()->for($account)->create(['provider_user_id' => '123456789012345678']);
    Queue::fake([SyncDiscordRoleJob::class]);

    app(DiscordRoleSyncDispatcher::class)->dispatchForAccount($account);

    Queue::assertPushedOn(
        JobQueue::INTERACTIVE->value,
        SyncDiscordRoleJob::class,
        fn (SyncDiscordRoleJob $job): bool => $job->discordUserId === '123456789012345678'
            && $job->accountEvent === null,
    );
});

it('queues nothing for an account without a linked Discord account', function () {
    $account = Account::factory()->create();
    ExternalAccount::factory()->create();
    Queue::fake([SyncDiscordRoleJob::class]);

    app(DiscordRoleSyncDispatcher::class)->dispatchForAccountId($account->id);

    Queue::assertNothingPushed();
});

it('queues an account event sync for a Discord user', function () {
    Queue::fake([SyncDiscordRoleJob::class]);

    app(DiscordRoleSyncDispatcher::class)->dispatchForDiscordUserId('123456789012345678', 'disconnected');

    Queue::assertPushedOn(
        JobQueue::INTERACTIVE->value,
        SyncDiscordRoleJob::class,
        fn (SyncDiscordRoleJob $job): bool => $job->discordUserId === '123456789012345678'
            && $job->accountEvent === 'disconnected',
    );
});

it('queues a bulk sync for every linked Discord account', function () {
    ExternalAccount::factory()->create(['provider_user_id' => '123456789012345678']);
    ExternalAccount::factory()->create(['provider_user_id' => '234567890123456789']);
    Queue::fake([SyncDiscordRoleJob::class]);

    app(DiscordRoleSyncDispatcher::class)->dispatchForAllLinkedAccounts();

    $queuedDiscordUserIds = Queue::pushed(SyncDiscordRoleJob::class)
        ->filter(fn (SyncDiscordRoleJob $job): bool => $job->queue === JobQueue::BULK->value && $job->accountEvent === null)
        ->map(fn (SyncDiscordRoleJob $job): string => $job->discordUserId)
        ->sort()
        ->values()
        ->all();
    expect($queuedDiscordUserIds)->toBe(['123456789012345678', '234567890123456789']);
});

it('runs the sync only after the surrounding transaction commits', function (bool $commits, int $expectedCallbacks) {
    config([
        'queue.default' => 'sync',
        'services.discord.bot_callback_url' => 'https://bot.example.test/discord/role-sync',
        'services.discord.callback_secret' => 'callback-secret',
    ]);
    Http::fake(['https://bot.example.test/discord/role-sync' => Http::response([], 202)]);

    try {
        DB::transaction(function () use ($commits): void {
            app(DiscordRoleSyncDispatcher::class)->dispatchForDiscordUserId('123456789012345678', 'linked');
            Http::assertNothingSent();

            if (! $commits) {
                throw new RuntimeException('Simulated failure after dispatching.');
            }
        });
    } catch (RuntimeException) {
    }

    Http::assertSentCount($expectedCallbacks);
})->with([
    'committed' => [true, 1],
    'rolled back' => [false, 0],
]);

it('releases the uniqueness lock when the surrounding transaction rolls back', function () {
    config([
        'queue.default' => 'sync',
        'services.discord.bot_callback_url' => 'https://bot.example.test/discord/role-sync',
        'services.discord.callback_secret' => 'callback-secret',
    ]);
    Http::fake(['https://bot.example.test/discord/role-sync' => Http::response([], 202)]);
    try {
        DB::transaction(function (): void {
            app(DiscordRoleSyncDispatcher::class)->dispatchForDiscordUserId('123456789012345678', 'disconnected');

            throw new RuntimeException('Simulated failure after dispatching.');
        });
    } catch (RuntimeException) {
    }

    app(DiscordRoleSyncDispatcher::class)->dispatchForDiscordUserId('123456789012345678', 'disconnected');

    Http::assertSentCount(1);
});
