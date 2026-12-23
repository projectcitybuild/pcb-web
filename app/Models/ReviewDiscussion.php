<?php

namespace App\Models;

use App\Domains\ReviewDiscussions\Data\ReviewDiscussionStatus;
use Database\Factories\ReviewDiscussionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

final class ReviewDiscussion extends Model
{
    /** @use HasFactory<ReviewDiscussionFactory> */
    use HasFactory;

    public const PROVIDER_DISCORD = 'discord';
    public const PURPOSE_REVIEW = 'review';

    protected $fillable = [
        'discussable_type',
        'discussable_id',
        'purpose',
        'provider',
        'external_guild_id',
        'external_channel_id',
        'external_thread_id',
        'external_starter_message_id',
        'status',
        'last_message_at',
        'last_synced_at',
    ];
    protected $casts = [
        'status' => ReviewDiscussionStatus::class,
        'last_message_at' => 'datetime',
        'last_synced_at' => 'datetime',
    ];

    /** @return MorphTo<Model, $this> */
    public function discussable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return HasMany<ReviewDiscussionMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(ReviewDiscussionMessage::class)
            ->orderBy('discord_created_at')
            ->orderBy('id');
    }

    public function scopePurpose(Builder $query, string $purpose): Builder
    {
        return $query->where('purpose', $purpose);
    }

    public function scopeForExternalThread(Builder $query, string $provider, string $threadId): Builder
    {
        return $query->where('provider', $provider)->where('external_thread_id', $threadId);
    }
}
