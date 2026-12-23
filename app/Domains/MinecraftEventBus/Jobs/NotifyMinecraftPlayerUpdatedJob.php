<?php

namespace App\Domains\MinecraftEventBus\Jobs;

use App\Core\Data\JobQueue;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftEventBus\UseCases\PostEventToServer;
use App\Models\Server;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Unique until it starts, so that several changes made together cause one sync.
 */
class NotifyMinecraftPlayerUpdatedJob implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 60;

    public function __construct(
        public Server $server,
        public readonly MinecraftUUID $uuid,
    ) {
        $this->server = $server->withoutRelations();
        $this->onQueue(JobQueue::INTERACTIVE->value);
    }

    public function uniqueId(): string
    {
        return $this->server->id.':'.$this->uuid->trimmed();
    }

    public function handle(PostEventToServer $postToServer): void
    {
        $postToServer->send(
            server: $this->server,
            path: 'events/player/sync',
            payload: [
                'uuid' => $this->uuid->trimmed(),
            ],
        );
    }
}
