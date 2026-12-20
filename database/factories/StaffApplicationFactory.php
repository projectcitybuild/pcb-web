<?php

namespace Database\Factories;

use App\Domains\StaffApplications\Data\PcbService;
use App\Domains\StaffApplications\Data\StaffApplicationStatus;
use App\Domains\StaffApplications\Data\StaffTeam;
use App\Models\Account;
use App\Models\StaffApplication;

/**
 * @extends Factory<StaffApplication>
 */
class StaffApplicationFactory extends Factory
{
    protected $model = StaffApplication::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'minecraft_alias' => $this->faker->userName(),
            'discord_username' => $this->faker->userName(),
            'real_name' => $this->faker->name(),
            'age' => $this->faker->numberBetween(16, 40),
            'pronouns' => 'They/Them',
            'services_used' => [PcbService::MINECRAFT->value, PcbService::DISCORD->value],
            'country' => 'Australia',
            'timezone' => '+10:00 (Australia (eastern))',
            'has_been_banned' => false,
            'ban_explanation' => null,
            'recommended_by' => $this->faker->userName(),
            'team' => $this->faker->randomElement(StaffTeam::cases()),
            'motivation' => $this->faker->paragraph(),
            'additional_information' => $this->faker->sentence(),
            'other_server_positions' => 'None',
            'status' => StaffApplicationStatus::PENDING,
        ];
    }

    public function approved(): self
    {
        return $this->state(fn () => [
            'status' => StaffApplicationStatus::APPROVED,
            'closed_at' => now(),
        ]);
    }

    public function denied(): self
    {
        return $this->state(fn () => [
            'status' => StaffApplicationStatus::DENIED,
            'denied_reason' => $this->faker->paragraph(),
            'closed_at' => now(),
        ]);
    }
}
