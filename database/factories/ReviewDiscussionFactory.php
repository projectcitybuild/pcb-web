<?php

namespace Database\Factories;

use App\Domains\ReviewDiscussions\Data\ReviewDiscussionStatus;
use App\Models\Account;
use App\Models\BuilderRankApplication;
use App\Models\ReviewDiscussion;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends Factory<ReviewDiscussion>
 */
class ReviewDiscussionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'discussable_type' => (new BuilderRankApplication)->getMorphClass(),
            'discussable_id' => BuilderRankApplication::factory()->for(Account::factory()),
            'purpose' => ReviewDiscussion::PURPOSE_REVIEW,
            'provider' => ReviewDiscussion::PROVIDER_DISCORD,
            'status' => ReviewDiscussionStatus::CREATING,
        ];
    }

    public function forDiscussable(Model $discussable): static
    {
        return $this->state(fn () => [
            'discussable_type' => $discussable->getMorphClass(),
            'discussable_id' => $discussable->getKey(),
        ]);
    }

    public function active(string $threadId = '100000000000000001'): static
    {
        return $this->state(fn () => [
            'status' => ReviewDiscussionStatus::ACTIVE,
            'external_guild_id' => '100000000000000000',
            'external_channel_id' => '100000000000000002',
            'external_thread_id' => $threadId,
            'external_starter_message_id' => $threadId,
        ]);
    }
}
