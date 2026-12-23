<?php

use App\Core\Data\JobQueue;
use App\Core\Data\NotificationChannel;
use App\Core\Domains\Discord\Data\DiscordMessage;
use App\Core\Domains\Discord\DiscordWebhook;
use App\Domains\SecurityAlerts\Notifications\SecurityAlertCreatedNotification;
use App\Domains\SecurityAlerts\Notifications\SecurityAlertResolvedNotification;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\SecurityAlert;
use Illuminate\Http\Client\RequestException;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

it('queues alert notifications on the critical queue with retry handling', function () {
    Queue::fake([SendQueuedNotifications::class]);
    $alert = SecurityAlert::factory()->create();

    Notification::route(NotificationChannel::DISCORD->value, 'https://discord.example.test/webhooks/security-alerts')
        ->notify(new SecurityAlertCreatedNotification($alert->id));

    $job = Queue::pushed(SendQueuedNotifications::class)->sole();
    expect($job->queue)->toBe(JobQueue::CRITICAL->value);
    expect($job->tries)->toBe(5);
    expect($job->backoff())->toBe([10, 60, 300]);
});

it('queues resolved alert notifications on the critical queue with retry handling', function () {
    Queue::fake([SendQueuedNotifications::class]);
    $alert = SecurityAlert::factory()->create([
        'status' => 'closed',
        'resolution_reason' => 'false_positive',
    ]);

    Notification::route(NotificationChannel::DISCORD->value, 'https://discord.example.test/webhooks/security-alerts')
        ->notify(new SecurityAlertResolvedNotification($alert->id));

    $job = Queue::pushed(SendQueuedNotifications::class)->sole();
    expect($job->queue)->toBe(JobQueue::CRITICAL->value);
    expect($job->tries)->toBe(5);
    expect($job->backoff())->toBe([10, 60, 300]);
});

it('mentions the configured staff role', function () {
    config(['discord.security_alert_staff_role_id' => '12345678901234567']);
    $alert = SecurityAlert::factory()->create([
        'severity' => 'low',
        'player_name' => 'ExamplePlayer',
        'description' => 'A suspicious item was detected.',
    ]);

    $message = (new SecurityAlertCreatedNotification($alert->id))->toDiscord($alert);

    expect($message->content)->toBe('<@&12345678901234567>');
    expect($message->allowedMentions)->toBe([
        'parse' => [],
        'roles' => ['12345678901234567'],
    ]);
    expect($message->embeds[0]->description)->toBe('A suspicious item was detected.');
    expect($message->embeds[0]->url)->toBe(route(RoutesWebAdmin::REVIEW_SECURITY_ALERTS_SHOW, $alert));
    expect($message->embeds[0]->fields[0]->value)->toBe('LOW');
    expect($message->embeds[0]->fields[1]->value)->toBe('ExamplePlayer');
});

it('includes resolution details in the Discord notification', function () {
    $alert = SecurityAlert::factory()->create([
        'status' => 'closed',
        'resolution_reason' => 'false_positive',
    ]);

    $message = (new SecurityAlertResolvedNotification($alert->id))->toDiscord($alert);

    expect($message->embeds[0]->title)->toBe('Resolved: Invalid item detected');
    expect($message->embeds[0]->color)->toBe('36A64F');
    expect($message->embeds[0]->fields[3]->value)->toBe('FALSE POSITIVE');
});

it('surfaces a transient Discord webhook failure so queued delivery can retry', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://discord.example.test/webhooks/security-alerts*' => Http::response('Discord is unavailable.', 503),
    ]);

    expect(fn () => app(DiscordWebhook::class)->send(
        'https://discord.example.test/webhooks/security-alerts',
        new DiscordMessage(content: 'Security alert'),
        wait: true,
    ))->toThrow(RequestException::class);
});

it('does not mention staff when no staff role is configured', function () {
    config(['discord.security_alert_staff_role_id' => '']);
    $alert = SecurityAlert::factory()->create();

    $message = (new SecurityAlertCreatedNotification($alert->id))->toDiscord($alert);

    expect($message->content)->toBeNull()
        ->and($message->allowedMentions)->toBeNull();
});

it('colours the created alert embed by severity', function (string $severity, string $colour) {
    $alert = SecurityAlert::factory()->create(['severity' => $severity]);

    $message = (new SecurityAlertCreatedNotification($alert->id))->toDiscord($alert);

    expect($message->embeds[0]->color)->toBe($colour);
})->with([
    'low' => ['low', '36A64F'],
    'medium' => ['medium', 'E0A400'],
    'high' => ['high', 'E67E22'],
    'critical' => ['critical', 'C0392B'],
]);

it('identifies the player by name, then UUID, then as unknown', function (?string $playerName, ?string $playerUuid, string $expected) {
    $alert = SecurityAlert::factory()->create([
        'player_name' => $playerName,
        'player_uuid' => $playerUuid,
    ]);

    $createdMessage = (new SecurityAlertCreatedNotification($alert->id))->toDiscord($alert);
    $resolvedMessage = (new SecurityAlertResolvedNotification($alert->id))->toDiscord($alert);

    expect($createdMessage->embeds[0]->fields[1]->value)->toBe($expected)
        ->and($resolvedMessage->embeds[0]->fields[1]->value)->toBe($expected);
})->with([
    'name' => ['ExamplePlayer', '069a79f444e94726a5befca90e38aaf5', 'ExamplePlayer'],
    'uuid only' => [null, '069a79f444e94726a5befca90e38aaf5', '069a79f444e94726a5befca90e38aaf5'],
    'neither' => [null, null, 'Unknown player'],
]);

it('names the reviewer who resolved the alert', function () {
    $reviewer = Account::factory()->create(['username' => 'ReviewerOne']);
    $alert = SecurityAlert::factory()->create([
        'status' => 'closed',
        'closed_by' => $reviewer->id,
        'resolution_reason' => 'confirmed_violation',
    ]);

    $message = (new SecurityAlertResolvedNotification($alert->id))->toDiscord($alert);

    expect($message->embeds[0]->fields[3]->value)->toBe('CONFIRMED VIOLATION')
        ->and($message->embeds[0]->fields[4]->value)->toBe('ReviewerOne');
});

it('falls back to an unknown reviewer and resolution when they are missing', function () {
    $alert = SecurityAlert::factory()->create(['closed_by' => null, 'resolution_reason' => null]);

    $message = (new SecurityAlertResolvedNotification($alert->id))->toDiscord($alert);

    expect($message->embeds[0]->fields[3]->value)->toBe('UNKNOWN')
        ->and($message->embeds[0]->fields[4]->value)->toBe('Unknown reviewer');
});

it('logs an error when alert notification delivery exhausts its retries', function (string $notificationClass, string $logMessage) {
    Log::spy();
    $exception = new RuntimeException('Discord is unavailable.');

    (new $notificationClass('alert-123'))->failed($exception);

    Log::shouldHaveReceived('error')
        ->with($logMessage, ['alert_id' => 'alert-123', 'exception' => $exception])
        ->once();
})->with([
    'created' => [SecurityAlertCreatedNotification::class, 'Security alert Discord notification exhausted its retries.'],
    'resolved' => [SecurityAlertResolvedNotification::class, 'Resolved security alert Discord notification exhausted its retries.'],
]);
