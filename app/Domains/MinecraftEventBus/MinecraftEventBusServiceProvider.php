<?php

namespace App\Domains\MinecraftEventBus;

use App\Console\Commands\PruneMinecraftServerEvents;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use App\Domains\MinecraftEventBus\Data\ServerEventType;
use App\Domains\MinecraftEventBus\Data\ServerMailEventData;
use App\Domains\MinecraftEventBus\Events\CosmeticsUpdated;
use App\Domains\MinecraftEventBus\Events\IpAddressBanned;
use App\Domains\MinecraftEventBus\Events\MinecraftConfigUpdated;
use App\Domains\MinecraftEventBus\Events\MinecraftPlayerUpdated;
use App\Domains\MinecraftEventBus\Events\MinecraftUuidBanned;
use App\Domains\MinecraftEventBus\Events\PlayerMailReceived;
use App\Domains\MinecraftEventBus\Services\ServerEventQueue;
use App\Domains\MinecraftPlayers\Services\MinecraftPlayerPresence;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerIp;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class MinecraftEventBusServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    public function boot(): void
    {
        Event::listen(fn (MinecraftPlayerUpdated $event) => $this->publishPlayerChange($event->player));

        // The server fetches the player, sees the ban and kicks them
        Event::listen(fn (MinecraftUuidBanned $event) => $this->publishPlayerChange($event->ban->bannedPlayer));

        // Every connection is recorded with its IP address, so these are all the players who can be online from it
        Event::listen(fn (IpAddressBanned $event) => MinecraftPlayer::query()
            ->whereIn('id', MinecraftPlayerIp::query()->where('ip', $event->ban->ip_address)->select('player_id'))
            ->get()
            ->each($this->publishPlayerChange(...)));

        Event::listen(fn (MinecraftConfigUpdated $event) => $this->events()->publishChange(ServerEventType::CONFIG_CHANGED));

        Event::listen(fn (CosmeticsUpdated $event) => $this->events()->publishChange(ServerEventType::COSMETICS_CHANGED));

        Event::listen(function (PlayerMailReceived $event): void {
            // Only the servers that a recipient is online on are told
            app(MinecraftPlayerPresence::class)
                ->onlinePlayerUuidsByServer($event->playerIds)
                ->each(fn (array $uuids, int $serverId) => $this->events()->publishMail($serverId, new ServerMailEventData(
                    player_uuids: $uuids,
                    category: $event->category,
                    sender: $event->senderName,
                )));
        });

        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->command(PruneMinecraftServerEvents::class, 'Remove expired Minecraft server events')
                ->hourly();
        });
    }

    private function publishPlayerChange(MinecraftPlayer $player): void
    {
        $this->events()->publishChange(
            ServerEventType::PLAYER_CHANGED,
            key: (new MinecraftUUID($player->uuid))->trimmed(),
        );
    }

    private function events(): ServerEventQueue
    {
        return app(ServerEventQueue::class);
    }
}
