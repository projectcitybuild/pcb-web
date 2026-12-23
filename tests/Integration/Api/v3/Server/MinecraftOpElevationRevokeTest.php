<?php

use App\Core\Data\NotificationChannel;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftPim\Notifications\OpRevokedNotification;
use App\Models\MinecraftPlayer;
use App\Models\PlayerOpElevation;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    config(['discord.webhook_op_elevation_channel' => 'https://discord.example.test/op-elevations']);
});

it('rejects requests without a server token', function () {
    Notification::fake();
    $player = MinecraftPlayer::factory()->create();
    $elevation = PlayerOpElevation::factory()->for($player, 'player')->active()->create();

    $this->postJson('http://api.localhost/v3/server/pim/op/revoke', [
        'uuid' => $player->uuid,
    ])->assertUnauthorized();

    expect($elevation->fresh()->ended_at->isFuture())->toBeTrue();
    Notification::assertNothingSent();
});

it('rejects an invalid Minecraft UUID with 422', function () {
    Notification::fake();

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/revoke', [
            'uuid' => 'invalid',
        ])
        ->assertInvalid(['uuid']);

    Notification::assertNothingSent();
});

it('ends the active elevation now and notifies Discord', function () {
    Notification::fake();
    $this->travelTo('2026-12-21 10:00:00');
    $player = MinecraftPlayer::factory()->create();
    $elevation = PlayerOpElevation::factory()->for($player, 'player')->create([
        'started_at' => '2026-12-21 09:00:00',
        'ended_at' => '2026-12-21 12:00:00',
    ]);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/revoke', [
            'uuid' => $player->uuid,
        ])
        ->assertOk()
        ->assertJsonPath('id', $elevation->id)
        ->assertJsonPath('ended_at', '2026-12-21T10:00:00.000000Z');

    $this->assertDatabaseHas(PlayerOpElevation::tableName(), [
        'id' => $elevation->id,
        'started_at' => '2026-12-21 09:00:00',
        'ended_at' => '2026-12-21 10:00:00',
    ]);
    Notification::assertSentOnDemand(
        OpRevokedNotification::class,
        fn (OpRevokedNotification $notification, array $channels, object $notifiable): bool => $channels === [NotificationChannel::DISCORD->value]
            && $notifiable->routes[NotificationChannel::DISCORD->value] === 'https://discord.example.test/op-elevations',
    );
});

it('only ends the requesting player\'s elevation', function () {
    Notification::fake();
    $player = MinecraftPlayer::factory()->create();
    PlayerOpElevation::factory()->for($player, 'player')->active()->create();
    $otherElevation = PlayerOpElevation::factory()->active()->create();

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/revoke', [
            'uuid' => $player->uuid,
        ])
        ->assertOk();

    expect($otherElevation->fresh()->ended_at->isFuture())->toBeTrue();
});

it('rejects a revoke with 404 when the player has no active elevation', function () {
    Notification::fake();
    $player = MinecraftPlayer::factory()->create();
    $endedElevation = PlayerOpElevation::factory()->for($player, 'player')->create([
        'started_at' => '2026-12-20 09:00:00',
        'ended_at' => '2026-12-20 12:00:00',
    ]);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/revoke', [
            'uuid' => $player->uuid,
        ])
        ->assertNotFound()
        ->assertExactJson([
            'id' => 'not_elevated',
            'message' => 'You are not currently OP elevated',
        ]);

    $this->assertDatabaseHas(PlayerOpElevation::tableName(), [
        'id' => $endedElevation->id,
        'ended_at' => '2026-12-20 12:00:00',
    ]);
    Notification::assertNothingSent();
});

it('rejects a second revoke with 404 after the elevation has ended', function () {
    Notification::fake();
    $player = MinecraftPlayer::factory()->create();
    PlayerOpElevation::factory()->for($player, 'player')->active()->create();

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/revoke', ['uuid' => $player->uuid])
        ->assertOk();
    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/revoke', ['uuid' => $player->uuid])
        ->assertNotFound();

    Notification::assertSentOnDemandTimes(OpRevokedNotification::class, 1);
});

it('rejects an unknown player with 404', function () {
    Notification::fake();

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/revoke', [
            'uuid' => MinecraftUUID::random()->trimmed(),
        ])
        ->assertNotFound()
        ->assertExactJson(['id' => 'unknown_player', 'message' => 'No player has this UUID']);

    Notification::assertNothingSent();
});

it('ends the elevation and logs an error when the Discord channel is not configured', function (?string $channel) {
    Notification::fake();
    Log::spy();
    config(['discord.webhook_op_elevation_channel' => $channel]);
    $player = MinecraftPlayer::factory()->create();
    $elevation = PlayerOpElevation::factory()->for($player, 'player')->create([
        'started_at' => now()->subHour(),
        'ended_at' => now()->addHour(),
    ]);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/revoke', ['uuid' => $player->uuid])
        ->assertOk();

    expect($elevation->fresh()->ended_at->isFuture())->toBeFalse();
    Notification::assertNothingSent();
    Log::shouldHaveReceived('error')
        ->with('OP elevation ended without a Discord notification: discord.webhook_op_elevation_channel is missing.', ['elevation_id' => $elevation->id])
        ->once();
})->with(['empty' => '', 'unset' => null]);
