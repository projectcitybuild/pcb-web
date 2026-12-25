<?php

namespace App\Domains\MinecraftEventBus\Jobs;

use App\Core\Data\JobQueue;
use App\Domains\MinecraftEventBus\UseCases\PostEventToServer;
use App\Models\Server;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Tells the server to fetch the cosmetics again. The cosmetics aren't in the event, because jobs can run out of order
 * and an older list must not replace a newer one.
 */
class NotifyCosmeticsUpdatedJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Server $server,
    ) {
        $this->server = $server->withoutRelations();
        $this->onQueue(JobQueue::INTERACTIVE->value);
    }

    public function handle(PostEventToServer $postEventToServer): void
    {
        $postEventToServer->send(server: $this->server, path: 'events/cosmetics/sync', payload: []);
    }
}
