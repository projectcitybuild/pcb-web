<?php

namespace App\Core\Domains\Scheduling;

use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

/**
 * Adds tasks to the schedule. Every task needs a title, because staff see it on the background jobs page.
 */
final readonly class TaskSchedule
{
    public function __construct(
        private Schedule $schedule,
    ) {}

    /**
     * @param  string  $command  Command name or class
     */
    public function command(string $command, string $title): Event
    {
        return $this->withTitle($this->schedule->command($command), $title);
    }

    /**
     * @param  string|null  $name  Identifies the task in place of the class name of the job
     */
    public function job(object $job, string $title, ?string $name = null): CallbackEvent
    {
        $event = $this->schedule->job($job);
        if ($name !== null) {
            $event->name($name);
        }

        return $this->withTitle($event, $title);
    }

    /**
     * @template TEvent of Event
     *
     * @param  TEvent  $event
     * @return TEvent
     */
    private function withTitle(Event $event, string $title): Event
    {
        $event->withAttributes([
            'admin_title' => $title,
            'admin_subtitle' => $event->getSummaryForDisplay() ?: $event->command,
        ]);

        return $event;
    }
}
