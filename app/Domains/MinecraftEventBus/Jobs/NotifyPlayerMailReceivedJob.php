<?php

namespace App\Domains\MinecraftEventBus\Jobs;

use App\Core\Data\JobQueue;
use App\Domains\MinecraftEventBus\UseCases\PostEventToServer;
use App\Domains\MinecraftPlayerMail\Data\MailCategory;
use App\Models\Server;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class NotifyPlayerMailReceivedJob implements ShouldQueue
{
    use Queueable;

    /**
     * A late notification has little value, and players see their mail when they next join. Thus an unreachable
     * server must not hold the queue with retries.
     */
    public int $tries = 1;

    /**
     * @param  list<string>  $playerUuids
     */
    public function __construct(
        public Server $server,
        public readonly array $playerUuids,
        public readonly MailCategory $category,
        public readonly string $senderName,
    ) {
        $this->server = $server->withoutRelations();
        $this->onQueue(JobQueue::INTERACTIVE->value);
    }

    public function handle(PostEventToServer $postToServer): void
    {
        $postToServer->send(
            server: $this->server,
            path: 'events/mail/received',
            payload: [
                'player_uuids' => $this->playerUuids,
                'category' => $this->category->value,
                'sender' => $this->senderName,
            ],
            connectTimeoutSeconds: 3,
            timeoutSeconds: 5,
            loggedPayload: [
                'player_count' => count($this->playerUuids),
                'category' => $this->category->value,
            ],
        );
    }
}
