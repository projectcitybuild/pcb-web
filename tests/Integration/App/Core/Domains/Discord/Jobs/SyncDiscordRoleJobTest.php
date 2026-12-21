<?php

use App\Core\Data\JobQueue;
use App\Core\Domains\Discord\Jobs\SyncDiscordRoleJob;
use App\Domains\BackgroundJobs\Data\BackgroundJobRunStatus;
use App\Models\BackgroundJobRun;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

const SYNC_JOB_BOT_CALLBACK_URL = 'https://bot.example.test/discord/role-sync';
const SYNC_JOB_FIXED_SYNC_ID = '8f2b9c4e-1d3a-4b5c-9e6f-7a8b9c0d1e2f';

beforeEach(function () {
    config([
        'services.discord.bot_callback_url' => SYNC_JOB_BOT_CALLBACK_URL,
        'services.discord.callback_secret' => 'callback-secret',
    ]);
});

describe('sending the callback', function () {
    it('sends a signed, idempotent account event callback to the bot', function () {
        $this->travelTo(CarbonImmutable::createFromTimestampUTC(1767225600));
        Str::createUuidsUsing(fn () => Uuid::fromString(SYNC_JOB_FIXED_SYNC_ID));
        Http::fake([SYNC_JOB_BOT_CALLBACK_URL => Http::response([], 202)]);
        $job = (new SyncDiscordRoleJob('123456789012345678', 'linked'))->withFakeQueueInteractions();

        $job->handle();

        Http::assertSent(fn (Request $request): bool => $request->url() === SYNC_JOB_BOT_CALLBACK_URL
            && $request->method() === 'POST'
            && $request->body() === '{"discord_user_id":"123456789012345678","sync_id":"'.SYNC_JOB_FIXED_SYNC_ID.'","account_event":"linked"}'
            && $request->hasHeader('Content-Type', 'application/json')
            && $request->hasHeader('Idempotency-Key', SYNC_JOB_FIXED_SYNC_ID)
            && $request->hasHeader('X-Discord-Timestamp', '1767225600')
            && $request->hasHeader('X-Discord-Signature', 'sha256=829405d01bdab1306e32006ab454ee20143d1c8a86ee0a2a897f6af1926182e6'));
        $job->assertNotFailed();
    });

    it('omits the account event from a routine sync callback', function () {
        $this->travelTo(CarbonImmutable::createFromTimestampUTC(1767225600));
        Str::createUuidsUsing(fn () => Uuid::fromString(SYNC_JOB_FIXED_SYNC_ID));
        Http::fake([SYNC_JOB_BOT_CALLBACK_URL => Http::response([], 204)]);

        (new SyncDiscordRoleJob('123456789012345678'))->handle();

        Http::assertSent(fn (Request $request): bool => $request->body() === '{"discord_user_id":"123456789012345678","sync_id":"'.SYNC_JOB_FIXED_SYNC_ID.'"}'
            && $request->hasHeader('X-Discord-Signature', 'sha256=69dc43669d518081a0f6b1a9a435269cf715f9d285c4046dd7b92b24e37d326e'));
    });

    it('uses the same idempotency key when a job is retried', function () {
        Http::fake([SYNC_JOB_BOT_CALLBACK_URL => Http::response([], 202)]);
        $job = new SyncDiscordRoleJob('123456789012345678');
        $retriedJob = unserialize(serialize($job));

        $job->handle();
        $retriedJob->handle();

        $idempotencyKeys = Http::recorded()
            ->map(fn (array $exchange): string => $exchange[0]->header('Idempotency-Key')[0])
            ->unique();
        expect($idempotencyKeys)->toHaveCount(1);
    });

    it('allows the internal bot service over HTTP in production', function () {
        app()->detectEnvironment(fn (): string => 'production');
        config(['services.discord.bot_callback_url' => 'http://pcb-discord-bot:3000/webhooks/discord/role-sync']);
        Http::fake(['http://pcb-discord-bot:3000/webhooks/discord/role-sync' => Http::response([], 202)]);

        (new SyncDiscordRoleJob('123456789012345678'))->handle();

        Http::assertSentCount(1);
    });

    it('allows an external HTTPS callback in production', function () {
        app()->detectEnvironment(fn (): string => 'production');
        Http::fake([SYNC_JOB_BOT_CALLBACK_URL => Http::response([], 202)]);

        (new SyncDiscordRoleJob('123456789012345678'))->handle();

        Http::assertSentCount(1);
    });
});

describe('refusing unsafe configuration', function () {
    it('throws without contacting the bot when the callback configuration is incomplete', function (array $config) {
        config($config);
        Http::fake([]);

        expect(fn () => (new SyncDiscordRoleJob('123456789012345678'))->handle())
            ->toThrow(RuntimeException::class, 'Discord bot callback configuration is incomplete.');

        Http::assertNothingSent();
    })->with([
        'missing URL' => [['services.discord.bot_callback_url' => null]],
        'empty URL' => [['services.discord.bot_callback_url' => '']],
        'missing secret' => [['services.discord.callback_secret' => null]],
        'empty secret' => [['services.discord.callback_secret' => '']],
    ]);

    it('throws without contacting the bot when the callback URL is not a plain HTTP(S) URL', function (string $callbackUrl) {
        config(['services.discord.bot_callback_url' => $callbackUrl]);
        Http::fake([]);

        expect(fn () => (new SyncDiscordRoleJob('123456789012345678'))->handle())
            ->toThrow(RuntimeException::class, 'Discord bot callback URL must be a valid HTTP or HTTPS URL.');

        Http::assertNothingSent();
    })->with([
        'relative path' => '/discord/role-sync',
        'unsupported scheme' => 'ftp://bot.example.test/discord/role-sync',
        'unparseable' => 'https:///discord/role-sync',
        'embedded username' => 'https://bot@bot.example.test/discord/role-sync',
        'embedded credentials' => 'https://bot:secret@bot.example.test/discord/role-sync',
    ]);

    it('refuses an external HTTP callback in production', function () {
        app()->detectEnvironment(fn (): string => 'production');
        config(['services.discord.bot_callback_url' => 'http://bot.example.test/discord/role-sync']);
        Http::fake([]);

        expect(fn () => (new SyncDiscordRoleJob('123456789012345678'))->handle())
            ->toThrow(RuntimeException::class, 'Discord bot callback URL must use HTTPS outside the internal bot service.');

        Http::assertNothingSent();
    });
});

describe('handling bot responses', function () {
    it('throws so the queue retries when the bot is unavailable or rate limiting', function (int $status) {
        Http::fake([SYNC_JOB_BOT_CALLBACK_URL => Http::response([], $status)]);
        $job = (new SyncDiscordRoleJob('123456789012345678'))->withFakeQueueInteractions();

        expect(fn () => $job->handle())
            ->toThrow(RuntimeException::class, "Discord role sync callback returned HTTP {$status}.");

        $job->assertNotFailed();
    })->with([429, 500, 503]);

    it('fails without retrying and logs when the bot rejects the callback', function (int $status) {
        Log::spy();
        Str::createUuidsUsing(fn () => Uuid::fromString(SYNC_JOB_FIXED_SYNC_ID));
        Http::fake([SYNC_JOB_BOT_CALLBACK_URL => Http::response([], $status)]);
        $job = (new SyncDiscordRoleJob('123456789012345678'))->withFakeQueueInteractions();

        $job->handle();

        $job->assertFailedWith(new RuntimeException("Discord role sync callback returned HTTP {$status}."));
        Log::shouldHaveReceived('error')->once()->with('Discord role sync callback was rejected.', [
            'discord_user_id' => '123456789012345678',
            'sync_id' => SYNC_JOB_FIXED_SYNC_ID,
            'status' => $status,
        ]);
    })->with([400, 401, 403, 422]);

    it('records a rejected callback as a failed background job run', function () {
        config(['queue.default' => 'sync']);
        Http::fake([SYNC_JOB_BOT_CALLBACK_URL => Http::response([], 403)]);

        SyncDiscordRoleJob::dispatch('123456789012345678');

        $run = BackgroundJobRun::query()->sole();
        expect($run->status)->toBe(BackgroundJobRunStatus::FAILED);
        expect($run->queue)->toBe(JobQueue::DEFAULT->value);
        expect($run->metadata)->toMatchArray(['discord_user_id' => '123456789012345678']);
        expect($run->error_message)->toBe('The job failed. See application logs for details.');
    });

    it('logs the final failure with the exception class', function () {
        Log::spy();
        Str::createUuidsUsing(fn () => Uuid::fromString(SYNC_JOB_FIXED_SYNC_ID));
        $job = new SyncDiscordRoleJob('123456789012345678');

        $job->failed(new RuntimeException('Discord role sync callback returned HTTP 503.'));

        Log::shouldHaveReceived('error')->once()->with('Discord role sync callback failed after retries.', [
            'discord_user_id' => '123456789012345678',
            'sync_id' => SYNC_JOB_FIXED_SYNC_ID,
            'exception_class' => RuntimeException::class,
        ]);
    });
});

describe('uniqueness', function () {
    it('does not queue a duplicate sync for the same Discord user until the first is processed', function () {
        Queue::fake([SyncDiscordRoleJob::class]);

        SyncDiscordRoleJob::dispatch('123456789012345678');
        SyncDiscordRoleJob::dispatch('123456789012345678');
        SyncDiscordRoleJob::dispatch('234567890123456789');

        Queue::assertPushed(SyncDiscordRoleJob::class, fn (SyncDiscordRoleJob $job): bool => $job->discordUserId === '123456789012345678');
        Queue::assertPushedTimes(SyncDiscordRoleJob::class, 2);
    });

    it('queues an account event sync even while a routine sync is pending', function () {
        Queue::fake([SyncDiscordRoleJob::class]);

        SyncDiscordRoleJob::dispatch('123456789012345678');
        SyncDiscordRoleJob::dispatch('123456789012345678', 'disconnected');
        SyncDiscordRoleJob::dispatch('123456789012345678', 'disconnected');

        Queue::assertPushed(SyncDiscordRoleJob::class, fn (SyncDiscordRoleJob $job): bool => $job->accountEvent === 'disconnected');
        Queue::assertPushedTimes(SyncDiscordRoleJob::class, 2);
    });

    it('accepts a new sync once the pending one has started processing', function () {
        config(['queue.default' => 'sync']);
        $callbackCount = 0;
        Http::fake([
            SYNC_JOB_BOT_CALLBACK_URL => function (Request $request) use (&$callbackCount) {
                $callbackCount++;

                if ($callbackCount === 1) {
                    SyncDiscordRoleJob::dispatch($request['discord_user_id']);
                }

                return Http::response([], 202);
            },
        ]);

        SyncDiscordRoleJob::dispatch('123456789012345678');

        Http::assertSentCount(2);
    });
});
