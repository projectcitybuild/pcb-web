<?php

use App\Core\Data\JobQueue;
use App\Core\Data\NotificationChannel;
use App\Domains\MinecraftPim\Notifications\OpRevokedNotification;
use App\Domains\MinecraftPlayers\Jobs\FetchPlayerAliasJob;
use App\Models\MinecraftPlayer;
use App\Models\PlayerOpElevation;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Queue;

it('describes the player, reason and time the elevation ended', function () {
    $player = MinecraftPlayer::factory()->create([
        'uuid' => '069a79f444e94726a5befca90e38aaf5',
        'alias' => 'Notch',
    ]);
    $elevation = PlayerOpElevation::factory()->for($player, 'player')->create([
        'reason' => 'Fixing a broken warp',
        'started_at' => '2026-12-21 10:00:00',
        'ended_at' => '2026-12-21 11:15:00',
    ]);

    $embed = (new OpRevokedNotification($elevation))->toDiscord(new AnonymousNotifiable)->embeds[0];

    expect($embed->title)->toBe('Player cancelled OP elevation')
        ->and($embed->description)->toBe('Fixing a broken warp')
        ->and($embed->author->name)->toBe('Notch')
        ->and($embed->author->iconUrl)->toBe('https://minotar.net/helm/069a79f444e94726a5befca90e38aaf5')
        ->and(array_map(fn ($field) => [$field->name, $field->value], $embed->fields))->toBe([
            ['UUID', '069a79f444e94726a5befca90e38aaf5'],
            ['At', '2026-12-21 11:15:00'],
        ]);
});

it('names the author by UUID when the player has no alias', function () {
    Queue::fake([FetchPlayerAliasJob::class]);
    $player = MinecraftPlayer::factory()->create([
        'uuid' => '069a79f444e94726a5befca90e38aaf5',
        'alias' => null,
    ]);
    $elevation = PlayerOpElevation::factory()->for($player, 'player')->create();

    $embed = (new OpRevokedNotification($elevation))->toDiscord(new AnonymousNotifiable)->embeds[0];

    expect($embed->author->name)->toBe('069a79f444e94726a5befca90e38aaf5');
});

it('is delivered over Discord on the critical queue', function () {
    $notification = new OpRevokedNotification(new PlayerOpElevation);

    expect($notification->via(new AnonymousNotifiable))->toBe([NotificationChannel::DISCORD->value])
        ->and($notification->viaQueues())->toBe([NotificationChannel::DISCORD->value => JobQueue::CRITICAL->value]);
});
