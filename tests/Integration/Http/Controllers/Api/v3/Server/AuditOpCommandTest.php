<?php

use App\Core\Data\NotificationChannel;
use App\Domains\MinecraftPim\Notifications\OpCommandUsedNotification;
use App\Models\CommandAudit;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    config(['discord.webhook_op_elevation_channel' => 'https://discord.example.test/op-elevations']);
});

it('rejects requests without a server token', function () {
    Notification::fake();

    $this->postJson('http://api.localhost/v3/server/ingest/op-commands', [
        'command' => 'op Notch',
        'actor' => 'console',
        'ip' => '127.0.0.1',
    ])->assertUnauthorized();

    $this->assertDatabaseCount(CommandAudit::tableName(), 0);
    Notification::assertNothingSent();
});

it('stores an op audit with a slash-prefixed command and notifies Discord', function () {
    Notification::fake();
    $this->travelTo('2026-12-21 10:00:00');

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/ingest/op-commands', [
            'command' => 'op Notch',
            'actor' => 'console',
            'ip' => '127.0.0.1',
            'meta' => '{"foo": "bar"}',
        ])
        ->assertCreated();

    $this->assertDatabaseHas(CommandAudit::tableName(), [
        'command' => '/op Notch',
        'actor' => 'console',
        'ip' => '127.0.0.1',
        'meta' => '{"foo": "bar"}',
        'created_at' => '2026-12-21 10:00:00',
    ]);
    Notification::assertSentOnDemand(
        OpCommandUsedNotification::class,
        fn (OpCommandUsedNotification $notification, array $channels, object $notifiable): bool => $notifiable->routes[NotificationChannel::DISCORD->value] === 'https://discord.example.test/op-elevations',
    );
});

it('stores the longest command that fits the column once prefixed', function () {
    Notification::fake();
    $command = 'op '.str_repeat('a', 187);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/ingest/op-commands', [
            'command' => $command,
            'actor' => 'console',
            'ip' => '127.0.0.1',
        ])
        ->assertCreated();

    $this->assertDatabaseHas(CommandAudit::tableName(), ['command' => '/'.$command]);
});

it('does not double prefix a command that already starts with a slash', function () {
    Notification::fake();

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/ingest/op-commands', [
            'command' => '/op Notch',
            'actor' => 'rcon',
            'ip' => '127.0.0.1',
        ])
        ->assertCreated();

    $this->assertDatabaseHas(CommandAudit::tableName(), [
        'command' => '/op Notch',
        'meta' => null,
    ]);
});

it('rejects invalid input with 422 without storing an audit', function (array $payload, string $invalidField) {
    Notification::fake();

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/ingest/op-commands', [
            'command' => '/op Notch',
            'actor' => 'console',
            'ip' => '127.0.0.1',
            ...$payload,
        ])
        ->assertInvalid([$invalidField]);

    $this->assertDatabaseCount(CommandAudit::tableName(), 0);
    Notification::assertNothingSent();
})->with([
    'missing command' => [['command' => null], 'command'],
    'command too long for the column once prefixed' => [['command' => str_repeat('a', 191)], 'command'],
    'non-string command' => [['command' => ['op', 'Notch']], 'command'],
    'player actor' => [['actor' => 'player'], 'actor'],
    'invalid ip' => [['ip' => 'invalid-ip'], 'ip'],
    'invalid json meta' => [['meta' => 'invalid'], 'meta'],
]);

it('keeps the audit and logs an error when the Discord channel is not configured', function (?string $channel) {
    Notification::fake();
    Log::spy();
    config(['discord.webhook_op_elevation_channel' => $channel]);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/ingest/op-commands', [
            'command' => '/op Notch',
            'actor' => 'console',
            'ip' => '127.0.0.1',
        ])
        ->assertCreated();

    $this->assertDatabaseHas(CommandAudit::tableName(), ['command' => '/op Notch']);
    Notification::assertNothingSent();
    Log::shouldHaveReceived('error')
        ->with('OP command audited without a Discord notification: discord.webhook_op_elevation_channel is missing.', Mockery::type('array'))
        ->once();
})->with(['empty' => '', 'unset' => null]);
