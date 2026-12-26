<?php

use App\Domains\MinecraftEventBus\Data\ServerEventType;
use App\Models\MinecraftServerEvent;
use App\Models\ServerToken;

const POLL_URL = 'http://api.localhost/v3/server/events/poll';

it('rejects requests without a server token', function () {
    $this->postJson(POLL_URL, ['acknowledged_ids' => []])->assertUnauthorized();
});

it('returns the events of the server until it acknowledges them', function () {
    $token = ServerToken::factory()->create();
    [$config, $player, $mail] = MinecraftServerEvent::factory()->count(3)->sequence(
        ['type' => ServerEventType::CONFIG_CHANGED],
        ['type' => ServerEventType::PLAYER_CHANGED, 'key' => '069a79f444e94726a5befca90e38aaf5'],
        ['type' => ServerEventType::MAIL_RECEIVED, 'payload' => [
            'player_uuids' => ['069a79f444e94726a5befca90e38aaf5'],
            'category' => 'direct',
            'sender' => 'Notch',
        ]],
    )->create(['server_id' => $token->server_id]);
    MinecraftServerEvent::factory()->create();

    $all = [
        ['id' => $config->id, 'type' => 'config_changed', 'key' => null, 'mail' => null],
        ['id' => $player->id, 'type' => 'player_changed', 'key' => '069a79f444e94726a5befca90e38aaf5', 'mail' => null],
        ['id' => $mail->id, 'type' => 'mail_received', 'key' => null, 'mail' => [
            'player_uuids' => ['069a79f444e94726a5befca90e38aaf5'],
            'category' => 'direct',
            'sender' => 'Notch',
        ]],
    ];

    $this->withServerToken($token)->postJson(POLL_URL, ['acknowledged_ids' => []])->assertOk()->assertExactJson(['events' => $all]);
    // The older config event stays, because a server can acknowledge events out of order
    $this->postJson(POLL_URL, ['acknowledged_ids' => [$player->id, $mail->id]])->assertOk()->assertExactJson(['events' => [$all[0]]]);
    $this->postJson(POLL_URL, ['acknowledged_ids' => [$config->id]])->assertOk()->assertExactJson(['events' => []]);
});

it('does not let a server acknowledge the events of another server', function () {
    $event = MinecraftServerEvent::factory()->create();

    $this->withServerToken()->postJson(POLL_URL, ['acknowledged_ids' => [$event->id]])->assertOk();

    $this->assertModelExists($event);
});

it('stops returning an event when it expires', function () {
    $this->freezeSecond();
    $token = ServerToken::factory()->create();
    MinecraftServerEvent::factory()->create(['server_id' => $token->server_id, 'expires_at' => now()]);
    $valid = MinecraftServerEvent::factory()->create(['server_id' => $token->server_id, 'expires_at' => now()->addSecond()]);

    $this->withServerToken($token)->postJson(POLL_URL, ['acknowledged_ids' => []])
        ->assertJsonCount(1, 'events')
        ->assertJsonPath('events.0.id', $valid->id);
});
