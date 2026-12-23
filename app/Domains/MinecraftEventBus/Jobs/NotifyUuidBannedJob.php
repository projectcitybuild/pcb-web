<?php

namespace App\Domains\MinecraftEventBus\Jobs;

use App\Core\Data\JobQueue;
use App\Domains\MinecraftEventBus\Data\MinecraftPlayerApiData;
use App\Domains\MinecraftEventBus\Data\MinecraftPlayerBanData;
use App\Domains\MinecraftEventBus\UseCases\PostEventToServer;
use App\Models\GamePlayerBan;
use App\Models\Server;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class NotifyUuidBannedJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Server $server,
        public GamePlayerBan $ban,
    ) {
        $this->server = $server->withoutRelations();
        $this->onQueue(JobQueue::CRITICAL->value);
    }

    public function handle(PostEventToServer $postToServer): void
    {
        $this->ban->load('bannedPlayer', 'bannerPlayer');

        $postToServer->send(
            server: $this->server,
            path: 'events/ban/uuid',
            payload: [
                ...MinecraftPlayerBanData::fromModel($this->ban)->toArray(),
                'banned_player' => MinecraftPlayerApiData::fromModel($this->ban->bannedPlayer)->toArray(),
                'banner_player' => $this->ban->bannerPlayer === null
                    ? null
                    : MinecraftPlayerApiData::fromModel($this->ban->bannerPlayer)->toArray(),
            ],
        );
    }
}
