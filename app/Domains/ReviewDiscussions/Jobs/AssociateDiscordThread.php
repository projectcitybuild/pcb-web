<?php

namespace App\Domains\ReviewDiscussions\Jobs;

use App\Core\Data\JobQueue;
use App\Core\Domains\Discord\Data\DiscordWebhookResponse;
use App\Domains\ReviewDiscussions\Services\ReviewDiscussionService;
use App\Models\ReviewDiscussion;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Records a Discord thread that was created but could not be linked to its discussion inline.
 */
final class AssociateDiscordThread implements ShouldQueue
{
    use Dispatchable;
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [30, 120, 600, 1800];

    public function __construct(
        public readonly int $reviewDiscussionId,
        public readonly ?string $guildId,
        public readonly ?string $parentChannelId,
        public readonly DiscordWebhookResponse $response,
    ) {
        $this->onQueue(JobQueue::DEFAULT->value);
    }

    public function handle(ReviewDiscussionService $reviewDiscussionService): void
    {
        $reviewDiscussionService->associateDiscordThread(
            discussion: ReviewDiscussion::findOrFail($this->reviewDiscussionId),
            guildId: $this->guildId,
            parentChannelId: $this->parentChannelId,
            response: $this->response,
        );
    }
}
