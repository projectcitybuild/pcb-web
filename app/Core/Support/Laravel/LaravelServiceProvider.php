<?php

namespace App\Core\Support\Laravel;

use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use App\Core\Support\Laravel\SignedURL\Adapters\LaravelSignedURLGenerator;
use App\Core\Support\Laravel\SignedURL\SignedURLGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

final class LaravelServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    public function boot()
    {
        Schema::defaultStringLength(191);

        $this->app->bind(
            abstract: SignedURLGenerator::class,
            concrete: LaravelSignedURLGenerator::class,
        );

        // Fix the factory() function always searching for factory files with a relative namespace
        Factory::guessFactoryNamesUsing(function (string $modelName) {
            return 'Database\Factories\\'.class_basename($modelName).'Factory';
        });

        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->command('model:prune', 'Prune expired models')
                ->everyFifteenMinutes();
        });
    }
}
