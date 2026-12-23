<?php

namespace App\Core\Support\Telescope;

use App\Core\Domains\Environment\EnvironmentLevel;
use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use Illuminate\Support\ServiceProvider;
use Laravel\Telescope\TelescopeServiceProvider as LaravelTelescopeServiceProvider;

final class TelescopeServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    public function boot()
    {
        if (! $this->enabled()) {
            return;
        }

        $this->app->register(LaravelTelescopeServiceProvider::class);
        $this->app->register(InternalTelescopeServiceProvider::class);

        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->command('telescope:prune', 'Delete old Telescope entries')
                ->daily();
        });
    }

    private function enabled(): bool
    {
        $isLocalEnv = $this->app->environment(EnvironmentLevel::DEVELOPMENT->value);

        // Not installed on production environments
        $isInstalled = class_exists(LaravelTelescopeServiceProvider::class);

        return $isLocalEnv && $isInstalled;
    }
}
