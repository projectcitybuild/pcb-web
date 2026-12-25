<?php

namespace App\Http\Data\Admin\Review\StaffApplications;

use App\Domains\StaffApplications\Data\PcbService;
use App\Domains\StaffApplications\Data\StaffApplicationStatus;
use App\Domains\StaffApplications\Data\StaffTeam;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountData;
use App\Models\StaffApplication;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class AdminStaffApplicationData extends Data
{
    /**
     * @param  list<string>  $services_used  Human-readable service names
     */
    public function __construct(
        public int $id,
        public int $account_id,
        public string $minecraft_alias,
        public string $discord_username,
        public string $real_name,
        public int $age,
        public string $pronouns,
        public array $services_used,
        public string $country,
        public string $timezone,
        public bool $has_been_banned,
        public ?string $ban_explanation,
        public string $recommended_by,
        public StaffTeam $team,
        public string $motivation,
        public string $additional_information,
        public string $other_server_positions,
        public StaffApplicationStatus $status,
        public ?string $denied_reason,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $closed_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $created_at,
        public Optional|AdminAccountData|null $account,
    ) {}

    public static function fromModel(StaffApplication $application, bool $canViewEmail): self
    {
        return new self(
            id: $application->id,
            account_id: $application->account_id,
            minecraft_alias: $application->minecraft_alias,
            discord_username: $application->discord_username,
            real_name: $application->real_name,
            age: $application->age,
            pronouns: $application->pronouns,
            services_used: array_values(array_map(
                fn (string $service) => PcbService::tryFrom($service)?->humanReadable() ?? $service,
                $application->services_used,
            )),
            country: $application->country,
            timezone: $application->timezone,
            has_been_banned: $application->has_been_banned,
            ban_explanation: $application->ban_explanation,
            recommended_by: $application->recommended_by,
            team: $application->team,
            motivation: $application->motivation,
            additional_information: $application->additional_information,
            other_server_positions: $application->other_server_positions,
            status: $application->status,
            denied_reason: $application->denied_reason,
            closed_at: $application->closed_at,
            created_at: $application->created_at,
            account: match (true) {
                ! $application->relationLoaded('account') => Optional::create(),
                $application->account === null => null,
                default => AdminAccountData::fromModel($application->account, $canViewEmail),
            },
        );
    }
}
