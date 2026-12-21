<?php

use App\Core\Data\JobQueue;
use App\Domains\MinecraftEventBus\Events\IpAddressBanned;
use App\Domains\MinecraftEventBus\Events\MinecraftConfigUpdated;
use App\Domains\MinecraftEventBus\Events\MinecraftPlayerUpdated;
use App\Domains\MinecraftEventBus\Events\MinecraftUuidBanned;
use App\Domains\MinecraftEventBus\Jobs\NotifyIpBannedJob;
use App\Domains\MinecraftEventBus\Jobs\NotifyMinecraftConfigUpdatedJob;
use App\Domains\MinecraftEventBus\Jobs\NotifyMinecraftPlayerUpdatedJob;
use App\Domains\MinecraftEventBus\Jobs\NotifyUuidBannedJob;
use App\Models\GameIPBan;
use App\Models\GamePlayerBan;
use App\Models\MinecraftConfig;
use App\Models\MinecraftPlayer;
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
        && $request['config'] === ['warps' => ['items_per_page' => 20]]);
});
