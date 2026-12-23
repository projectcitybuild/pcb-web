<?php

namespace App\Domains\MinecraftBuilderRankApplications\UseCases;

use App\Domains\MinecraftBuilderRankApplications\Data\ApplicationStatus;
use App\Domains\MinecraftBuilderRankApplications\Data\BuilderRank;
use App\Domains\MinecraftBuilderRankApplications\Exceptions\ApplicationAlreadyInProgressException;
use App\Domains\MinecraftBuilderRankApplications\Notifications\BuilderRankAppSubmittedNotification;
use App\Domains\ReviewDiscussions\Services\ReviewDiscussionService;
use App\Models\Account;
use App\Models\BuilderRankApplication;

class CreateBuildRankApplication
{
    public function __construct(
        private readonly ReviewDiscussionService $reviewDiscussionService,
    ) {}

    /**
     * @throws ApplicationAlreadyInProgressException if the account already has an application in progress
     */
    public function execute(
        Account $account,
        string $minecraftAlias,
        BuilderRank $currentBuilderRank,
        string $buildLocation,
        string $buildDescription,
        ?string $additionalNotes,
    ): BuilderRankApplication {
        $existingApplication = BuilderRankApplication::where('status', ApplicationStatus::PENDING)
            ->where('account_id', $account->id)
            ->count();

        if ($existingApplication > 0) {
            throw new ApplicationAlreadyInProgressException;
        }

        $application = BuilderRankApplication::create([
            'account_id' => $account->id,
            'minecraft_alias' => $minecraftAlias,
            'current_builder_rank' => $currentBuilderRank->humanReadable(),
            'build_location' => $buildLocation,
            'build_description' => $buildDescription,
            'additional_notes' => $additionalNotes,
            'status' => ApplicationStatus::PENDING,
            'next_reminder_at' => now()->addWeek(),
            'closed_at' => null,
        ]);

        $this->reviewDiscussionService->findOrCreate($application);

        $application->notify(new BuilderRankAppSubmittedNotification($application));

        return $application;
    }
}
