<?php

namespace App\Models;

use Database\Factories\ReviewDiscussionMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ReviewDiscussionMessage extends Model
{
    /** @use HasFactory<ReviewDiscussionMessageFactory> */
    use HasFactory;

    protected $fillable = [
        'review_discussion_id',
        'external_message_id',
        'discord_author_id',
        'author_account_id',
        'author_username',
        'author_display_name',
        'author_avatar_url',
        'author_is_bot',
        'content',
        'attachments',
        'embeds',
        'discord_created_at',
        'discord_edited_at',
        'discord_deleted_at',
    ];
    protected $casts = [
        'author_is_bot' => 'boolean',
        'attachments' => 'array',
        'embeds' => 'array',
        'discord_created_at' => 'datetime',
        'discord_edited_at' => 'datetime',
        'discord_deleted_at' => 'datetime',
    ];

    /** @return BelongsTo<ReviewDiscussion, $this> */
    public function reviewDiscussion(): BelongsTo
    {
        return $this->belongsTo(ReviewDiscussion::class);
    }

    /** @return BelongsTo<Account, $this> */
    public function authorAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'author_account_id');
    }

    public function isDeleted(): bool
    {
        return $this->discord_deleted_at !== null;
    }
}
