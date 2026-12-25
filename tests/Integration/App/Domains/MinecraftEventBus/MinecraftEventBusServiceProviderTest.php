<?php

use App\Core\Data\JobQueue;
use App\Domains\MinecraftEventBus\Events\CosmeticsUpdated;
use App\Domains\MinecraftEventBus\Events\IpAddressBanned;
use App\Domains\MinecraftEventBus\Events\MinecraftConfigUpdated;
use App\Domains\MinecraftEventBus\Events\MinecraftPlayerUpdated;
use App\Domains\MinecraftEventBus\Events\MinecraftUuidBanned;
use App\Domains\MinecraftEventBus\Events\PlayerMailReceived;
use App\Domains\MinecraftEventBus\Jobs\NotifyCosmeticsUpdatedJob;
use App\Domains\MinecraftEventBus\Jobs\NotifyIpBannedJob;
use App\Domains\MinecraftEventBus\Jobs\NotifyMinecraftConfigUpdatedJob;
use App\Domains\MinecraftEventBus\Jobs\NotifyMinecraftPlayerUpdatedJob;
use App\Domains\MinecraftEventBus\Jobs\NotifyPlayerMailReceivedJob;
use App\Domains\MinecraftEventBus\Jobs\NotifyUuidBannedJob;
use App\Domains\MinecraftPlayerMail\Data\MailCategory;
use App\Models\GameIPBan;
use App\Models\GamePlayerBan;
use App\Models\MinecraftConfig;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use App\Models\Server;
use App\Models\ServerToken;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

/**
 * Creates a server with an event web port and a token, plus a server without a web port.
 */
function createEventBusServers(): Server
{
    $server = Server::factory()->create(['ip' => '10.0.0.5', 'web_port' => 8080]);
    ServerToken::factory()->create(['server_id' => $server->id, 'token' => 'event-token']);

    $serverWithoutEvents = Server::factory()->create(['ip' => '10.0.0.6', 'web_port' => null]);
    ServerToken::factory()->create(['server_id' => $serverWithoutEvents->id]);

    return $server;
}

it('queues a notification job for each server that accepts events', function (Closure $dispatchEvent, string $jobClass, JobQueue $queue) {
    $server = createEventBusServers();
    $secondServer = Server::factory()->create(['web_port' => 8081]);
    Queue::fake([$jobClass]);

    $dispatchEvent();

    Queue::assertPushedTimes($jobClass, 2);
    expect(Queue::pushed($jobClass)->map(fn (object $job): array => [$job->server->id, $job->queue])->all())
        ->toEqualCanonicalizing([
            [$server->id, $queue->value],
            [$secondServer->id, $queue->value],
        ]);
})->with([
    'player updated' => [
        fn () => MinecraftPlayerUpdated::dispatch(MinecraftPlayer::factory()->create()),
        NotifyMinecraftPlayerUpdatedJob::class,
        JobQueue::INTERACTIVE,
    ],
    'player banned' => [
        fn () => MinecraftUuidBanned::dispatch(GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create()),
        NotifyUuidBannedJob::class,
        JobQueue::CRITICAL,
    ],
    'IP banned' => [
        fn () => IpAddressBanned::dispatch(GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->create()),
        NotifyIpBannedJob::class,
        JobQueue::CRITICAL,
    ],
    'config updated' => [
        fn () => MinecraftConfigUpdated::dispatch(MinecraftConfig::factory()->create()),
        NotifyMinecraftConfigUpdatedJob::class,
        JobQueue::INTERACTIVE,
    ],
    'cosmetics updated' => [
        fn () => CosmeticsUpdated::dispatch(),
        NotifyCosmeticsUpdatedJob::class,
        JobQueue::INTERACTIVE,
    ],
]);

it('tells servers to resync an updated player by trimmed UUID', function () {
    createEventBusServers();
    $player = MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);
    Http::fake(['http://10.0.0.5:8080/events/player/sync' => Http::response()]);

    MinecraftPlayerUpdated::dispatch($player);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://10.0.0.5:8080/events/player/sync'
        && $request->hasHeader('Authorization', 'Bearer event-token')
        && $request->data() === ['uuid' => '069a79f444e94726a5befca90e38aaf5']);
});

it('sends a player ban to servers with the banned and banning players', function () {
    createEventBusServers();
    $bannedPlayer = MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);
    $staffPlayer = MinecraftPlayer::factory()->create(['uuid' => '853c80ef3c3749fdaa49938b674adae6']);
    $ban = GamePlayerBan::factory()
        ->bannedPlayer($bannedPlayer)
        ->bannedBy($staffPlayer)
        ->create(['reason' => 'Griefing']);
    Http::fake(['http://10.0.0.5:8080/events/ban/uuid' => Http::response()]);

    MinecraftUuidBanned::dispatch($ban);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://10.0.0.5:8080/events/ban/uuid'
        && $request['id'] === $ban->id
        && $request['reason'] === 'Griefing'
        && $request['banned_player']['uuid'] === '069a79f444e94726a5befca90e38aaf5'
        && $request['banner_player']['uuid'] === '853c80ef3c3749fdaa49938b674adae6');
});

it('sends an IP ban to servers with the banning player', function () {
    createEventBusServers();
    $staffPlayer = MinecraftPlayer::factory()->create(['uuid' => '853c80ef3c3749fdaa49938b674adae6']);
    $ban = GameIPBan::factory()->bannedBy($staffPlayer)->create(['ip_address' => '203.0.113.9']);
    Http::fake(['http://10.0.0.5:8080/events/ban/ip' => Http::response()]);

    IpAddressBanned::dispatch($ban);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://10.0.0.5:8080/events/ban/ip'
        && $request['id'] === $ban->id
        && $request['ip_address'] === '203.0.113.9'
        && $request['banner_player']['uuid'] === '853c80ef3c3749fdaa49938b674adae6');
});

it('sends an updated config to servers', function () {
    createEventBusServers();
    $config = MinecraftConfig::factory()->create([
        'version' => 7,
        'config' => ['warps' => ['items_per_page' => 20]],
    ]);
    Http::fake(['http://10.0.0.5:8080/events/config' => Http::response()]);

    MinecraftConfigUpdated::dispatch($config);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://10.0.0.5:8080/events/config'
        && $request['version'] === 7
        && json_decode($request->body(), true)['config'] === ['warps' => ['items_per_page' => 20]]);
});

/**
 * Opens a session for the player on the server, last reported as online at the given time.
 */
function playerOnline(MinecraftPlayer $player, Server $server, string $lastSeenAt = 'now'): void
{
    MinecraftPlayerSession::create([
        'player_id' => $player->id,
        'server_id' => $server->id,
        'starts_at' => now()->subHour(),
        'last_seen_at' => $lastSeenAt,
    ]);
}

it('tells only the servers that the mail recipients are online on', function () {
    $server = createEventBusServers();
    $otherServer = Server::factory()->create(['web_port' => 8081]);
    $idleServer = Server::factory()->create(['web_port' => 8082]);
    $recipient = MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);
    $otherRecipient = MinecraftPlayer::factory()->create(['uuid' => '853c80ef3c3749fdaa49938b674adae6']);
    $offlineRecipient = MinecraftPlayer::factory()->create();
    playerOnline($recipient, $server);
    playerOnline($otherRecipient, $otherServer);
    Queue::fake([NotifyPlayerMailReceivedJob::class]);

    PlayerMailReceived::dispatch(
        [$recipient->id, $otherRecipient->id, $offlineRecipient->id],
        MailCategory::ANNOUNCEMENT,
        'Staff',
    );

    Queue::assertPushedTimes(NotifyPlayerMailReceivedJob::class, 2);
    expect(Queue::pushed(NotifyPlayerMailReceivedJob::class)->map(fn (NotifyPlayerMailReceivedJob $job): array => [
        $job->server->id,
        $job->playerUuids,
        $job->queue,
        $job->tries,
    ])->all())->toEqualCanonicalizing([
        [$server->id, ['069a79f444e94726a5befca90e38aaf5'], JobQueue::INTERACTIVE->value, 1],
        [$otherServer->id, ['853c80ef3c3749fdaa49938b674adae6'], JobQueue::INTERACTIVE->value, 1],
    ]);
    Queue::assertNotPushed(NotifyPlayerMailReceivedJob::class, fn (NotifyPlayerMailReceivedJob $job): bool => $job->server->is($idleServer));
});

it('does not tell any server about mail for players that are offline', function (?string $lastSeenAt, bool $sessionEnded) {
    $this->freezeSecond();
    $server = createEventBusServers();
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
    Queue::fake([NotifyPlayerMailReceivedJob::class]);

    PlayerMailReceived::dispatch([$recipient->id], MailCategory::DIRECT, 'Notch');

    Queue::assertNotPushed(NotifyPlayerMailReceivedJob::class);
})->with([
    'never joined' => [null, false],
    'session ended' => ['1 minute', true],
    'server stopped reporting the player' => ['181 seconds', false],
]);

it('tells the server which online players received mail', function () {
    $server = createEventBusServers();
    $recipient = MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);
    playerOnline($recipient, $server);
    Http::fake(['http://10.0.0.5:8080/events/mail/received' => Http::response()]);

    PlayerMailReceived::dispatch([$recipient->id], MailCategory::DIRECT, 'Notch');

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://10.0.0.5:8080/events/mail/received'
        && $request->hasHeader('Authorization', 'Bearer event-token')
        && $request->data() === [
            'player_uuids' => ['069a79f444e94726a5befca90e38aaf5'],
            'category' => 'direct',
            'sender' => 'Notch',
        ]);
});

it('sends exactly the documented fields, since PCBridge parses events with its API models', function (Closure $dispatchEvent, string $schema, array $players) {
    createEventBusServers();
    Http::fake(['http://10.0.0.5:8080/*' => Http::response()]);

    $dispatchEvent();

    $payload = Http::recorded()->sole()[0]->data();
    $schemas = json_decode(file_get_contents(base_path('docs/openapi/v3.json')), true)['components']['schemas'];
    $documented = fn (string $name): array => array_keys($schemas[$name]['properties']);

    expect(array_keys($payload))->toEqualCanonicalizing([...$documented($schema), ...$players]);
    foreach ($players as $player) {
        expect(array_keys($payload[$player]))->toEqualCanonicalizing($documented('MinecraftPlayer'));
    }
})->with([
    'player banned' => [
        fn () => MinecraftUuidBanned::dispatch(GamePlayerBan::factory()
            ->bannedPlayer(MinecraftPlayer::factory())
            ->bannedBy(MinecraftPlayer::factory())
            ->create()),
        'MinecraftPlayerBanData',
        ['banned_player', 'banner_player'],
    ],
    'IP banned' => [
        fn () => IpAddressBanned::dispatch(GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->create()),
        'GameIPBan',
        ['banner_player'],
    ],
    'config updated' => [
        fn () => MinecraftConfigUpdated::dispatch(MinecraftConfig::factory()->create()),
        'MinecraftConfigApiData',
        [],
    ],
]);
