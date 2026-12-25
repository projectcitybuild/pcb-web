<?php

namespace App\Http\Data\Admin\Review;

use App\Models\ReviewDiscussionMessage;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class AdminReviewDiscussionMessageData extends Data
{
    /**
     * @param  list<array{id: string, filename: string, url: string, content_type: ?string, size: ?int}>|null  $attachments
     */
    public function __construct(
        public int $id,
        public string $discord_user_id,
        public string $author_username,
        public ?string $author_display_name,
        public ?string $author_avatar_url,
        public bool $author_is_bot,
        public ?string $content,
        public ?array $attachments,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public CarbonInterface $discord_created_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $discord_edited_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $discord_deleted_at,
        public ?string $discord_url,
    ) {}

    public static function fromModel(ReviewDiscussionMessage $message, ?string $threadUrl): self
    {
        return new self(
            id: $message->id,
            discord_user_id: $message->discord_author_id,
            author_username: $message->author_username,
            author_display_name: $message->author_display_name,
            author_avatar_url: $message->author_avatar_url,
            author_is_bot: $message->author_is_bot,
            content: $message->content,
            attachments: $message->attachments,
            discord_created_at: $message->discord_created_at,
            discord_edited_at: $message->discord_edited_at,
            discord_deleted_at: $message->discord_deleted_at,
            discord_url: $threadUrl === null ? null : $threadUrl.'/'.$message->external_message_id,
        );
    }
}
