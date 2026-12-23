<?php

use App\Core\Data\NotificationChannel;
use App\Domains\MinecraftBuilderRankApplications\Notifications\BuilderRankAppReminderNotification;
use App\Models\BuilderRankApplication;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->freezeSecond();
    config(['discord.webhook_architect_chat_channel' => 'https://example.com/webhook']);
});

it('reminds the architect chat of open applications that are due', function () {
    $dueApplications = BuilderRankApplication::factory()->count(2)->create([
        'next_reminder_at' => now()->subDay(),
    ]);
    BuilderRankApplication::factory()->create(['next_reminder_at' => now()->addDay()]);

    $this->artisan('build-rank-apps:remind')->assertSuccessful();

    Notification::assertSentOnDemand(
        BuilderRankAppReminderNotification::class,
        fn (BuilderRankAppReminderNotification $notification, array $channels, object $notifiable): bool => $notifiable->routes[NotificationChannel::DISCORD->value] === 'https://example.com/webhook'
            && $notification->openApps->pluck('id')->sort()->values()->all() === $dueApplications->pluck('id')->sort()->values()->all(),
    );
});

it('schedules the next reminder three days later only for applications that were reminded', function () {
    $dueApplication = BuilderRankApplication::factory()->create(['next_reminder_at' => now()->subDay()]);
    $notYetDueApplication = BuilderRankApplication::factory()->create(['next_reminder_at' => now()->addDay()]);

    $this->artisan('build-rank-apps:remind')->assertSuccessful();

    expect($dueApplication->refresh()->next_reminder_at->equalTo(now()->addDays(3)))->toBeTrue()
        ->and($notYetDueApplication->refresh()->next_reminder_at->equalTo(now()->addDay()))->toBeTrue();
});

it('never reminds about closed applications', function () {
    $closedApplication = BuilderRankApplication::factory()->approved()->create([
        'closed_at' => now()->subDay(),
        'next_reminder_at' => now()->subDay(),
    ]);

    $this->artisan('build-rank-apps:remind')->assertSuccessful();

    Notification::assertNothingSent();
    expect($closedApplication->refresh()->next_reminder_at->equalTo(now()->subDay()))->toBeTrue();
});

it('does nothing when no applications are due', function () {
    BuilderRankApplication::factory()->create(['next_reminder_at' => now()->addDays(2)]);

    $this->artisan('build-rank-apps:remind')->assertSuccessful();

    Notification::assertNothingSent();
});

it('reminds about at most the ten oldest due applications', function () {
    $applications = BuilderRankApplication::factory()
        ->count(12)
        ->sequence(fn ($sequence) => ['created_at' => now()->subDays(20 - $sequence->index)])
        ->create(['next_reminder_at' => now()->subMinute()]);

    $this->artisan('build-rank-apps:remind')->assertSuccessful();

    Notification::assertSentOnDemand(
        BuilderRankAppReminderNotification::class,
        fn (BuilderRankAppReminderNotification $notification): bool => $notification->openApps->pluck('id')->all() === $applications->take(10)->pluck('id')->all(),
    );
    expect($applications->last()->refresh()->next_reminder_at->equalTo(now()->subMinute()))->toBeTrue();
});

it('fails without changing reminder dates when the architect channel is not configured', function () {
    config(['discord.webhook_architect_chat_channel' => null]);
    $dueApplication = BuilderRankApplication::factory()->create(['next_reminder_at' => now()->subDay()]);

    expect(fn () => $this->artisan('build-rank-apps:remind')->run())
        ->toThrow(RuntimeException::class, 'No discord channel set for architects');

    expect($dueApplication->refresh()->next_reminder_at->equalTo(now()->subDay()))->toBeTrue();
    Notification::assertNothingSent();
});
