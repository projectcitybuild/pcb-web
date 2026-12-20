<?php

namespace App\Domains\StaffApplications\Data;

/**
 * The applicant's answers to the staff application form.
 */
final readonly class StaffApplicationSubmission
{
    /**
     * @param  list<PcbService>  $servicesUsed
     */
    public function __construct(
        public string $minecraftAlias,
        public string $discordUsername,
        public string $realName,
        public int $age,
        public string $pronouns,
        public array $servicesUsed,
        public string $country,
        public string $timezone,
        public bool $hasBeenBanned,
        public ?string $banExplanation,
        public string $recommendedBy,
        public StaffTeam $team,
        public string $motivation,
        public string $additionalInformation,
        public string $otherServerPositions,
    ) {}
}
