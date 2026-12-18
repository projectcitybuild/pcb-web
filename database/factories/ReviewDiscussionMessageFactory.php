<?php

namespace Database\Factories;

use App\Models\ReviewDiscussion;
use App\Models\ReviewDiscussionMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReviewDiscussionMessage>
 */
class ReviewDiscussionMessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'review_discussion_id' => ReviewDiscussion::factory(),
            'external_message_id' => fake()->unique()->numerify('##################'),
            'discord_author_id' => fake()->unique()->numerify('##################'),
            'author_account_id' => null,
            'author_username' => fake()->userName(),
            'author_display_name' => null,
            'author_avatar_url' => null,
            'author_is_bot' => false,
            'content' => fake()->sentence(),
            'attachments' => null,
            'embeds' => null,
            'discord_created_at' => now(),
            'discord_edited_at' => null,
            'discord_deleted_at' => null,
        ];
    }

    public function deleted(): static
    {
        return $this->state(fn () => ['discord_deleted_at' => now()]);
    }
}
