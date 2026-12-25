<?php

namespace App\Domains\MinecraftEventBus;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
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
use App\Domains\MinecraftPlayers\Services\MinecraftPlayerPresence;
use App\Models\Server;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

class MinecraftEventBusServiceProvider extends ServiceProvider
{
    public function boot()
    {
        Event::listen(function (MinecraftPlayerUpdated $event) {
            Log::debug('Dispatching NotifyMinecraftPlayerUpdatedJob');

            $servers = $this->getServers();
            Log::debug('Fetched servers', $servers->toArray());

            $servers->each(
                fn (Server $server) => NotifyMinecraftPlayerUpdatedJob::dispatch(
                    $server,
                    new MinecraftUUID($event->player->uuid),
                )
            );
        });

        Event::listen(function (MinecraftUuidBanned $event) {
            Log::debug('Dispatching NotifyUuidBannedJob');

            $this->getServers()->each(
                fn (Server $server) => NotifyUuidBannedJob::dispatch($server, $event->ban),
            );
        });

        Event::listen(function (IpAddressBanned $event) {
            Log::debug('Dispatching NotifyIpBannedJob');

            $this->getServers()->each(
                fn (Server $server) => NotifyIpBannedJob::dispatch($server, $event->ban),
            );
        });

        Event::listen(function (MinecraftConfigUpdated $event) {
            Log::debug('Dispatching NotifyMinecraftConfigUpdatedJob');

            $this->getServers()->each(
                fn (Server $server) => NotifyMinecraftConfigUpdatedJob::dispatch($server, $event->config),
            );
        });

        Event::listen(function (CosmeticsUpdated $event) {
            Log::debug('Dispatching NotifyCosmeticsUpdatedJob');

            $this->getServers()->each(
                fn (Server $server) => NotifyCosmeticsUpdatedJob::dispatch($server),
            );
        });

        Event::listen(function (PlayerMailReceived $event) {
            // Only the servers that a recipient is online on are told
            $onlineUuidsByServer = app(MinecraftPlayerPresence::class)->onlinePlayerUuidsByServer($event->playerIds);
            if ($onlineUuidsByServer->isEmpty()) {
                return;
            }

            $this->getServers()
                ->filter(fn (Server $server): bool => $onlineUuidsByServer->has($server->id))
                ->each(fn (Server $server) => NotifyPlayerMailReceivedJob::dispatch(
                    $server,
                    $onlineUuidsByServer->get($server->id),
                    $event->category,
                    $event->senderName,
                ));
        });
    }

    /**
     * @return Collection<int, Server>
     */
    private function getServers(): Collection
    {
        return Server::whereNotNull('web_port')->get();
    }
}
