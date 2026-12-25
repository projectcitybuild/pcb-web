<?php

use App\Domains\MinecraftEventBus\Data\ServerEventType;
use App\Domains\MinecraftEventBus\Events\CosmeticsUpdated;
use App\Domains\MinecraftEventBus\Events\IpAddressBanned;
use App\Domains\MinecraftEventBus\Events\MinecraftConfigUpdated;
use App\Domains\MinecraftEventBus\Events\MinecraftPlayerUpdated;
use App\Domains\MinecraftEventBus\Events\MinecraftUuidBanned;
use App\Domains\MinecraftEventBus\Events\PlayerMailReceived;
use App\Domains\MinecraftPlayerMail\Data\MailCategory;
use App\Models\GameIPBan;
use App\Models\GamePlayerBan;
use App\Models\MinecraftConfig;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerIp;
use App\Models\MinecraftPlayerSession;
use App\Models\MinecraftServerEvent;
use App\Models\Server;
use App\Models\ServerToken;

it('publishes a change once to each server that has a token', function (Closure $dispatchEvent, ServerEventType $type, ?string $key) {
    $server = ServerToken::factory()->create()->server;
    ServerToken::factory()->create(['server_id' => $server->id]);
    $otherServer = ServerToken::factory()->create()->server;
    Server::factory()->create();

    $dispatchEvent();

    expect(MinecraftServerEvent::all()->map(fn (MinecraftServerEvent $event): array => [$event->server_id, $event->type, $event->key])->all())
        ->toEqualCanonicalizing([
            [$server->id, $type, $key],
            [$otherServer->id, $type, $key],
        ]);
})->with([
    'player updated' => [
        fn () => MinecraftPlayerUpdated::dispatch(MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5'])),
        ServerEventType::PLAYER_CHANGED,
        '069a79f444e94726a5befca90e38aaf5',
    ],
    'player banned' => [
        fn () => MinecraftUuidBanned::dispatch(GamePlayerBan::factory()
            ->bannedPlayer(MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']))
            ->create()),
        ServerEventType::PLAYER_CHANGED,
        '069a79f444e94726a5befca90e38aaf5',
    ],
    'config updated' => [
        fn () => MinecraftConfigUpdated::dispatch(MinecraftConfig::factory()->create()),
        ServerEventType::CONFIG_CHANGED,
        null,
    ],
    'cosmetics updated' => [
        fn () => CosmeticsUpdated::dispatch(),
        ServerEventType::COSMETICS_CHANGED,
        null,
    ],
]);

it('publishes an IP ban as a change to every player who connected from that address', function () {
    ServerToken::factory()->create();
    $players = MinecraftPlayer::factory()->count(2)->create();
    $otherPlayer = MinecraftPlayer::factory()->create();
    foreach ($players as $player) {
        MinecraftPlayerIp::create(['player_id' => $player->id, 'ip' => '203.0.113.9', 'times_connected' => 1]);
    }
    MinecraftPlayerIp::create(['player_id' => $otherPlayer->id, 'ip' => '203.0.113.10', 'times_connected' => 1]);

    IpAddressBanned::dispatch(GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->create(['ip_address' => '203.0.113.9']));

    expect(MinecraftServerEvent::pluck('key')->all())
        ->toEqualCanonicalizing($players->map(fn (MinecraftPlayer $player): string => str_replace('-', '', $player->uuid))->all());
});

/**
 * Opens a session for the player on the server.
 */
function playerOnline(MinecraftPlayer $player, Server $server): void
{
    MinecraftPlayerSession::create([
        'player_id' => $player->id,
        'server_id' => $server->id,
        'starts_at' => now()->subHour(),
        'last_seen_at' => now(),
    ]);
}

it('tells only the servers that the mail recipients are online on', function () {
    [$server, $otherServer] = ServerToken::factory()->count(3)->create()->pluck('server');
    $recipient = MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);
    $otherRecipient = MinecraftPlayer::factory()->create(['uuid' => '853c80ef3c3749fdaa49938b674adae6']);
    $offlineRecipient = MinecraftPlayer::factory()->create();
    playerOnline($recipient, $server);
    playerOnline($otherRecipient, $otherServer);

    PlayerMailReceived::dispatch(
        [$recipient->id, $otherRecipient->id, $offlineRecipient->id],
        MailCategory::ANNOUNCEMENT,
        'Staff',
    );

    expect(MinecraftServerEvent::all()->map(fn (MinecraftServerEvent $event): array => [$event->server_id, $event->payload['player_uuids']])->all())
        ->toEqualCanonicalizing([
            [$server->id, ['069a79f444e94726a5befca90e38aaf5']],
            [$otherServer->id, ['853c80ef3c3749fdaa49938b674adae6']],
        ]);
});

it('does not tell any server about mail for players that are offline', function (?string $lastSeenAt, bool $sessionEnded) {
    $this->freezeSecond();
    $server = ServerToken::factory()->create()->server;
    $recipient = MinecraftPlayer::factory()->create();
    if ($lastSeenAt !== null) {
        MinecraftPlayerSession::create([
            'player_id' => $recipient->id,
            'server_id' => $server->id,
            'starts_at' => now()->subHour(),
            'last_seen_at' => now()->sub($lastSeenAt),
            'ends_at' => $sessionEnded ? now()->subMinute() : null,
            'seconds' => $sessionEnded ? 3540 : null,
        ]);
    }

    PlayerMailReceived::dispatch([$recipient->id], MailCategory::DIRECT, 'Notch');

    expect(MinecraftServerEvent::count())->toBe(0);
})->with([
    'never joined' => [null, false],
    'session ended' => ['1 minute', true],
    'server stopped reporting the player' => ['181 seconds', false],
]);
