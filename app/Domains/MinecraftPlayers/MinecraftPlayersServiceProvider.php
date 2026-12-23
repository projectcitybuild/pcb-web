<?php

namespace App\Domains\MinecraftPlayers;

use App\Console\Commands\CloseStaleMinecraftSessions;
use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use App\Domains\MinecraftPlayers\Events\PlayerCreatedEvent;
use App\Domains\MinecraftPlayers\Jobs\FetchPlayerAliasJob;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class MinecraftPlayersServiceProvider extends ServiceProvider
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
