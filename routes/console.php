<?php

use App\Console\Commands\CloseStaleMinecraftSessions;
use App\Console\Commands\DispatchItemContentAudits;
use App\Console\Commands\DispatchPaymentFulfilments;
use App\Console\Commands\MonitorItemContentAudits;
use App\Console\Commands\RecoverServerEventSecurityAlerts;
use App\Console\Commands\RecoverServerEventStats;
use App\Domains\ItemContentModeration\Jobs\PruneExpiredItemContentData;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new PruneExpiredItemContentData)
    ->daily()
    ->withoutOverlapping();

Schedule::command(DispatchItemContentAudits::class)
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command(MonitorItemContentAudits::class)
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command(DispatchPaymentFulfilments::class)
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command(RecoverServerEventStats::class)
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command(RecoverServerEventSecurityAlerts::class)
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command(CloseStaleMinecraftSessions::class)
    ->everyFiveMinutes()
    ->withoutOverlapping();
