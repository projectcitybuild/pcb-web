<?php

namespace Database\Factories;

use App\Domains\BackgroundJobs\Data\ScheduledTaskRunStatus;
use App\Models\ScheduledTaskRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduledTaskRun>
 */
class ScheduledTaskRunFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_id' => hash('sha256', fake()->uuid()),
            'task_name' => 'Example task',
            'status' => ScheduledTaskRunStatus::SUCCEEDED,
            'ran_in_background' => false,
            'exit_code' => 0,
            'exception_class' => null,
            'started_at' => now()->subSecond(),
            'finished_at' => now(),
            'duration_ms' => 1000,
        ];
    }

    public function forTask(string $taskId, string $taskName = 'Example task'): static
    {
        return $this->state(fn (): array => [
            'task_id' => $taskId,
            'task_name' => $taskName,
        ]);
    }

    public function running(): static
    {
        return $this->state(fn (): array => [
            'status' => ScheduledTaskRunStatus::RUNNING,
            'exit_code' => null,
            'finished_at' => null,
            'duration_ms' => null,
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (): array => [
            'status' => ScheduledTaskRunStatus::FAILED,
            'exit_code' => 1,
            'exception_class' => 'RuntimeException',
        ]);
    }
}
