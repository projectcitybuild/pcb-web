<?php

use App\Core\Data\NotificationChannel;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftPim\Notifications\OpGrantedNotification;
use App\Models\MinecraftPlayer;
use App\Models\PlayerOpElevation;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    config(['discord.webhook_op_elevation_channel' => 'https://discord.example.test/op-elevations']);
});

it('rejects requests without a server token', function () {
    Notification::fake();
    $player = MinecraftPlayer::factory()->create();

    $this->postJson('http://api.localhost/v3/server/pim/op/grant', [
        'uuid' => $player->uuid,
        'reason' => 'Fixing a broken warp',
    ])->assertUnauthorized();

    $this->assertDatabaseCount(PlayerOpElevation::tableName(), 0);
    Notification::assertNothingSent();
});

it('rejects an invalid Minecraft UUID with 422', function () {
    Notification::fake();

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/grant', [
            'uuid' => 'invalid',
            'reason' => 'Fixing a broken warp',
        ])
        ->assertInvalid(['uuid']);

    $this->assertDatabaseCount(PlayerOpElevation::tableName(), 0);
    Notification::assertNothingSent();
});

it('rejects a missing reason with 422', function () {
    Notification::fake();
    $player = MinecraftPlayer::factory()->create();

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/grant', [
            'uuid' => $player->uuid,
        ])
        ->assertInvalid(['reason']);

    $this->assertDatabaseCount(PlayerOpElevation::tableName(), 0);
    Notification::assertNothingSent();
});

it('creates a three hour elevation and notifies Discord', function () {
    Notification::fake();
    $this->travelTo('2026-12-21 10:00:00');
    $player = MinecraftPlayer::factory()->create(['alias' => 'Builder']);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/grant', [
            'uuid' => $player->uuid,
            'reason' => 'Fixing a broken warp',
        ])
        ->assertCreated()
        ->assertJsonPath('player_id', $player->id)
        ->assertJsonPath('reason', 'Fixing a broken warp')
        ->assertJsonPath('started_at', '2026-12-21T10:00:00.000000Z')
        ->assertJsonPath('ended_at', '2026-12-21T13:00:00.000000Z');

    $this->assertDatabaseHas(PlayerOpElevation::tableName(), [
        'player_id' => $player->id,
        'reason' => 'Fixing a broken warp',
        'started_at' => '2026-12-21 10:00:00',
        'ended_at' => '2026-12-21 13:00:00',
    ]);
    Notification::assertSentOnDemand(
        OpGrantedNotification::class,
        fn (OpGrantedNotification $notification, array $channels, object $notifiable): bool => $channels === [NotificationChannel::DISCORD->value]
            && $notifiable->routes[NotificationChannel::DISCORD->value] === 'https://discord.example.test/op-elevations',
    );
});

it('accepts a dashed Minecraft UUID for a player stored with a trimmed UUID', function () {
    Notification::fake();
    $player = MinecraftPlayer::factory()->create();

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/grant', [
            'uuid' => (new MinecraftUUID($player->uuid))->full(),
            'reason' => 'Fixing a broken warp',
        ])
        ->assertCreated();

    $this->assertDatabaseHas(PlayerOpElevation::tableName(), ['player_id' => $player->id]);
});

it('grants a new elevation when the previous one has ended', function () {
    Notification::fake();
    $player = MinecraftPlayer::factory()->create();
    PlayerOpElevation::factory()->for($player, 'player')->ended()->create();

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/grant', [
            'uuid' => $player->uuid,
            'reason' => 'Fixing a broken warp',
        ])
        ->assertCreated();

    $this->assertDatabaseCount(PlayerOpElevation::tableName(), 2);
    Notification::assertSentOnDemandTimes(OpGrantedNotification::class, 1);
});

it('rejects a grant with 409 and the remaining time while an elevation is active', function () {
    Notification::fake();
    $this->travelTo('2026-12-21 10:00:00');
    $player = MinecraftPlayer::factory()->create();
    PlayerOpElevation::factory()->for($player, 'player')->create([
        'started_at' => '2026-12-21 09:00:00',
        'ended_at' => '2026-12-21 11:30:00',
    ]);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/grant', [
            'uuid' => $player->uuid,
            'reason' => 'Fixing a broken warp',
        ])
        ->assertConflict()
        ->assertExactJson([
            'id' => 'already_elevated',
            'message' => 'You are already OP elevated (1h 30m remaining)',
        ]);

    $this->assertDatabaseCount(PlayerOpElevation::tableName(), 1);
    Notification::assertNothingSent();
});

it('treats an elevation ending exactly now as inactive', function () {
    Notification::fake();
    $this->travelTo('2026-12-21 10:00:00');
    $player = MinecraftPlayer::factory()->create();
    PlayerOpElevation::factory()->for($player, 'player')->create([
        'started_at' => '2026-12-21 07:00:00',
        'ended_at' => '2026-12-21 10:00:00',
    ]);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/grant', [
            'uuid' => $player->uuid,
            'reason' => 'Fixing a broken warp',
        ])
        ->assertCreated();
});

it('does not consider another player\'s active elevation', function () {
    Notification::fake();
    $player = MinecraftPlayer::factory()->create();
    PlayerOpElevation::factory()->active()->create();

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/grant', [
            'uuid' => $player->uuid,
            'reason' => 'Fixing a broken warp',
        ])
        ->assertCreated();
});

it('rejects an unknown player with 404 without recording an elevation', function () {
    Notification::fake();

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/grant', [
            'uuid' => MinecraftUUID::random()->trimmed(),
            'reason' => 'Fixing a broken warp',
        ])
        ->assertNotFound()
        ->assertExactJson(['id' => 'unknown_player', 'message' => 'No player has this UUID']);

    $this->assertDatabaseCount(PlayerOpElevation::tableName(), 0);
    Notification::assertNothingSent();
});

it('refuses the grant without recording an elevation when the Discord channel is not configured', function (?string $channel) {
    Notification::fake();
    config(['discord.webhook_op_elevation_channel' => $channel]);
    $player = MinecraftPlayer::factory()->create();

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/grant', [
            'uuid' => $player->uuid,
            'reason' => 'Fixing a broken warp',
        ])
        ->assertInternalServerError();

    $this->assertDatabaseCount(PlayerOpElevation::tableName(), 0);
    Notification::assertNothingSent();
})->with(['empty' => '', 'unset' => null]);

it('locks the player row while checking for an active elevation so simultaneous grants are serialised', function () {
    Notification::fake();
    $player = MinecraftPlayer::factory()->create();
    $lockingQueries = [];
    DB::listen(function (QueryExecuted $query) use (&$lockingQueries) {
        if (str_contains($query->sql, '`minecraft_players`') && str_ends_with($query->sql, 'for update')) {
            $lockingQueries[] = $query->sql;
        }
    });

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/pim/op/grant', [
            'uuid' => $player->uuid,
            'reason' => 'Fixing a broken warp',
        ])
        ->assertCreated();

    expect($lockingQueries)->toHaveCount(1);
});
