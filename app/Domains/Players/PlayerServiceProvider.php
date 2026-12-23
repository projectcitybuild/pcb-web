<?php

namespace App\Domains\Players;

use App\Console\Commands\CloseStaleMinecraftSessions;
use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use App\Domains\Players\Events\PlayerCreatedEvent;
use App\Domains\Players\Jobs\FetchPlayerAliasJob;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class PlayerServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    public function boot()
    {
        Event::listen(function (PlayerCreatedEvent $event) {
            $player = $event->player;

            if ($player->alias === null || $player->alias === '') {
                FetchPlayerAliasJob::dispatch($player);
            }
        });

        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->command(CloseStaleMinecraftSessions::class, 'Close stale Minecraft sessions')
                ->everyFiveMinutes()
                ->withoutOverlapping();
        });
    }
}
