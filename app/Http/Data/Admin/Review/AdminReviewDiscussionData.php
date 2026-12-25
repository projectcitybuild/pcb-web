<?php

namespace App\Http\Data\Admin\Review;

use App\Domains\ReviewDiscussions\Data\ReviewDiscussionStatus;
use App\Models\ReviewDiscussion;
use Illuminate\Pagination\CursorPaginator;
use Spatie\LaravelData\Data;

class AdminReviewDiscussionData extends Data
{
    /**
     * @param  list<AdminReviewDiscussionMessageData>  $messages  Chronological order (oldest first)
     */
    public function __construct(
        public int $id,
        public ReviewDiscussionStatus $status,
        public ?string $thread_url,
        public array $messages,
        public ?string $next_cursor,
    ) {}

    public static function fromModel(ReviewDiscussion $discussion, CursorPaginator $messagePage): self
    {
        $threadUrl = $discussion->external_guild_id !== null && $discussion->external_thread_id !== null
            ? "https://discord.com/channels/{$discussion->external_guild_id}/{$discussion->external_thread_id}"
            : null;

        $messages = collect($messagePage->items())
            ->reverse()
            ->map(fn ($message) => AdminReviewDiscussionMessageData::fromModel($message, $threadUrl))
            ->values()
            ->all();

        return new self(
            id: $discussion->id,
            status: $discussion->status,
            thread_url: $threadUrl,
            messages: $messages,
            next_cursor: $messagePage->nextCursor()?->encode(),
        );
    }
}
