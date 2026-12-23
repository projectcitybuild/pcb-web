<?php

use App\Core\Data\JobQueue;
use App\Core\Data\NotificationChannel;
use App\Domains\MinecraftPim\Notifications\OpCommandUsedNotification;
use App\Models\CommandAudit;
use Illuminate\Notifications\AnonymousNotifiable;

it('describes the command, actor, IP and time in a Discord embed', function () {
    $audit = CommandAudit::create([
        'command' => '/op Notch',
        'actor' => 'console',
        'ip' => '203.0.113.10',
        'meta' => null,
        'created_at' => '2026-12-21 10:00:00',
    ]);

    $embed = (new OpCommandUsedNotification($audit))->toDiscord(new AnonymousNotifiable)->embeds[0];

    expect($embed->title)->toBe('Command Used')
        ->and($embed->description)->toBe('/op Notch')
        ->and($embed->author->name)->toBe('console')
        ->and($embed->fields[0]->name)->toBe('IP')
        ->and($embed->fields[0]->value)->toBe('203.0.113.10')
        ->and($embed->fields[1]->name)->toBe('At')
        ->and($embed->fields[1]->value)->toBe('2026-12-21 10:00:00');
});

it('is delivered over Discord on the default queue', function () {
    $notification = new OpCommandUsedNotification(new CommandAudit);

    expect($notification->via(new AnonymousNotifiable))->toBe([NotificationChannel::DISCORD->value])
        ->and($notification->viaQueues())->toBe([NotificationChannel::DISCORD->value => JobQueue::DEFAULT->value]);
});
