<?php

namespace Database\Seeders;

use App\Domains\ReviewDiscussions\Data\ReviewDiscussionStatus;
use App\Models\BuilderRankApplication;
use App\Models\ReviewDiscussion;
use App\Models\ReviewDiscussionMessage;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;

class ReviewDiscussionSeeder extends Seeder
{
    private const REVIEWER_REPLIES = [
        'Thanks for applying! Could you share a few more screenshots of the build?',
        'Looks solid so far. How long did the build take?',
        'Nice work on the terraforming. Any plans to add interior detail?',
        'I have a question about the materials used in the roof section.',
        'Reviewed the coordinates. Everything is within the approved build area.',
    ];

    public function run(): void
    {
        BuilderRankApplication::query()
            ->with('account')
            ->whereDoesntHave('reviewDiscussions')
            ->each(fn (BuilderRankApplication $application) => $this->seedDiscussion($application));
    }

    private function seedDiscussion(BuilderRankApplication $application): void
    {
        $discussion = ReviewDiscussion::factory()
            ->forDiscussable($application)
            ->active(fake()->unique()->numerify('1#################'))
            ->create([
                'status' => $application->isReviewed()
                    ? ReviewDiscussionStatus::ARCHIVED
                    : ReviewDiscussionStatus::ACTIVE,
            ]);

        $lastMessageAt = $this->seedMessages($discussion, $application);

        $discussion->update([
            'last_message_at' => $lastMessageAt,
            'last_synced_at' => now(),
        ]);
    }

    /**
     * Alternates between the applicant and reviewers, starting with the applicant's build description.
     *
     * @return CarbonInterface The timestamp of the most recent message
     */
    private function seedMessages(ReviewDiscussion $discussion, BuilderRankApplication $application): CarbonInterface
    {
        $sentAt = $application->created_at;

        foreach (range(0, fake()->numberBetween(2, 5)) as $index) {
            $isApplicant = $index % 2 === 0;
            $sentAt = $sentAt->copy()->addMinutes(fake()->numberBetween(15, 240));

            ReviewDiscussionMessage::factory()->create([
                'review_discussion_id' => $discussion->id,
                'author_account_id' => $isApplicant ? $application->account_id : null,
                'author_username' => $isApplicant ? $application->minecraft_alias : fake()->userName(),
                'author_is_bot' => false,
                'content' => match (true) {
                    $index === 0 => $application->build_description,
                    $isApplicant => fake()->sentence(),
                    default => fake()->randomElement(self::REVIEWER_REPLIES),
                },
                'discord_created_at' => $sentAt,
            ]);
        }

        return $sentAt;
    }
}
