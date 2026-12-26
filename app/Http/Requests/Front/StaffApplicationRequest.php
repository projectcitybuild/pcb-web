<?php

namespace App\Http\Requests\Front;

use App\Domains\StaffApplications\Data\PcbService;
use App\Domains\StaffApplications\Data\StaffApplicationFormOptions;
use App\Domains\StaffApplications\Data\StaffApplicationSubmission;
use App\Domains\StaffApplications\Data\StaffTeam;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StaffApplicationRequest extends FormRequest
{
    public const PRONOUNS_OTHER = 'other';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'minecraft_username' => ['required', 'string', 'max:191'],
            'discord_username' => ['required', 'string', 'max:191'],
            'real_name' => ['required', 'string', 'max:191'],
            'age' => ['required', 'integer', 'min:1', 'max:120'],
            'pronouns' => ['required', Rule::in([...StaffApplicationFormOptions::PRONOUNS, self::PRONOUNS_OTHER])],
            'pronouns_other' => ['exclude_unless:pronouns,'.self::PRONOUNS_OTHER, 'required', 'string', 'max:100'],
            'services_used' => ['required', 'array', 'min:1'],
            'services_used.*' => ['distinct', Rule::enum(PcbService::class)],
            'country' => ['required', Rule::in(StaffApplicationFormOptions::COUNTRIES)],
            'timezone' => ['required', Rule::in(StaffApplicationFormOptions::TIMEZONES)],
            'has_been_banned' => ['required', 'boolean'],
            'ban_explanation' => ['exclude_unless:has_been_banned,1', 'required', 'string', 'max:5000'],
            'recommended_by' => ['required', 'string', 'max:191'],
            'team' => ['required', Rule::enum(StaffTeam::class)],
            'motivation' => ['required', 'string', 'max:5000'],
            'additional_information' => ['required', 'string', 'max:5000'],
            'other_server_positions' => ['required', 'string', 'max:5000'],
            'agreement' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'services_used' => 'PCB services',
            'has_been_banned' => 'ban history',
            'ban_explanation' => 'ban explanation',
            'pronouns_other' => 'pronouns',
            'other_server_positions' => 'disclosure',
        ];
    }

    public function toSubmission(): StaffApplicationSubmission
    {
        $pronouns = $this->validated('pronouns') === self::PRONOUNS_OTHER
            ? $this->validated('pronouns_other')
            : $this->validated('pronouns');

        return new StaffApplicationSubmission(
            minecraftAlias: $this->validated('minecraft_username'),
            discordUsername: $this->validated('discord_username'),
            realName: $this->validated('real_name'),
            age: (int) $this->validated('age'),
            pronouns: $pronouns,
            servicesUsed: array_map(fn (string $service) => PcbService::from($service), $this->validated('services_used')),
            country: $this->validated('country'),
            timezone: $this->validated('timezone'),
            hasBeenBanned: $this->boolean('has_been_banned'),
            banExplanation: $this->validated('ban_explanation'),
            recommendedBy: $this->validated('recommended_by'),
            team: StaffTeam::from($this->validated('team')),
            motivation: $this->validated('motivation'),
            additionalInformation: $this->validated('additional_information'),
            otherServerPositions: $this->validated('other_server_positions'),
        );
    }
}
