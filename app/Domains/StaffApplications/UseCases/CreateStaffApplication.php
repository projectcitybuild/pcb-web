<?php

namespace App\Domains\StaffApplications\UseCases;

use App\Domains\ReviewDiscussions\Services\ReviewDiscussionService;
use App\Domains\StaffApplications\Data\PcbService;
use App\Domains\StaffApplications\Data\StaffApplicationStatus;
use App\Domains\StaffApplications\Data\StaffApplicationSubmission;
use App\Domains\StaffApplications\Exceptions\StaffApplicationAlreadyInProgressException;
use App\Domains\StaffApplications\Notifications\StaffAppSubmittedNotification;
use App\Models\Account;
use App\Models\StaffApplication;

final class CreateStaffApplication
{
    public function __construct(
        private readonly ReviewDiscussionService $reviewDiscussionService,
    ) {}

    /**
     * @throws StaffApplicationAlreadyInProgressException if the account already has an application awaiting review
     */
    public function execute(Account $account, StaffApplicationSubmission $submission): StaffApplication
    {
        $hasPendingApplication = StaffApplication::pending()
            ->where('account_id', $account->id)
            ->exists();

        if ($hasPendingApplication) {
            throw new StaffApplicationAlreadyInProgressException;
        }

        $application = StaffApplication::create([
            'account_id' => $account->id,
            'minecraft_alias' => $submission->minecraftAlias,
            'discord_username' => $submission->discordUsername,
            'real_name' => $submission->realName,
            'age' => $submission->age,
            'pronouns' => $submission->pronouns,
            'services_used' => array_map(fn (PcbService $service) => $service->value, $submission->servicesUsed),
            'country' => $submission->country,
            'timezone' => $submission->timezone,
            'has_been_banned' => $submission->hasBeenBanned,
            'ban_explanation' => $submission->hasBeenBanned ? $submission->banExplanation : null,
            'recommended_by' => $submission->recommendedBy,
            'team' => $submission->team,
            'motivation' => $submission->motivation,
            'additional_information' => $submission->additionalInformation,
            'other_server_positions' => $submission->otherServerPositions,
            'status' => StaffApplicationStatus::PENDING,
        ]);

        $this->reviewDiscussionService->findOrCreate($application);

        $application->notify(new StaffAppSubmittedNotification($application));

        return $application;
    }
}
