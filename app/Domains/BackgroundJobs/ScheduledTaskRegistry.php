<?php

namespace App\Domains\BackgroundJobs;

use Cron\CronExpression;
use DateTimeZone;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Carbon;
use RuntimeException;
use Throwable;

final class ScheduledTaskRegistry
{
    /**
     * How long after its due time a task may start before it counts as missed. Tasks in one scheduler
     * tick run one after another, so a slow task delays those after it.
     */
    public const MISSED_AFTER_MINUTES = 5;

    public function __construct(
        private Schedule $schedule,
        private Container $container,
        private Dispatcher $events,
    ) {}

    /**
     * @return list<array{
     *     id: string,
     *     name: string,
     *     subtitle: string,
     *     expression: string,
     *     frequency: string,
     *     timezone: string,
     *     nextRunAt: string,
     *     secondsUntilNextRun: int,
     *     lastDueAt: string,
     *     expectedToRun: bool
     * }>
     */
    public function all(): array
    {
        $now = now();
        $app = $this->container->make(Application::class);

        return array_map(function (array $identifiedEvent) use ($now, $app): array {
            $event = $identifiedEvent['event'];
            $nextRun = $this->nextRunDate($event, $now);

            return [
                'id' => $identifiedEvent['id'],
                'name' => $event->attributes['admin_title'] ?? $event->getSummaryForDisplay(),
                'subtitle' => $event->attributes['admin_subtitle'] ?? $event->command ?? $event->getSummaryForDisplay(),
                'expression' => $event->expression,
                'frequency' => $this->frequency($event->expression),
                'timezone' => $this->timezone($event),
                'nextRunAt' => $nextRun->toISOString(),
                'secondsUntilNextRun' => max(0, $nextRun->getTimestamp() - $now->getTimestamp()),
                'lastDueAt' => $this->lastDueDate($event, $now->copy()->subMinutes(self::MISSED_AFTER_MINUTES))->toISOString(),
                'expectedToRun' => $event->runsInEnvironment($app->environment())
                    && ($event->runsInMaintenanceMode() || ! $app->isDownForMaintenance()),
            ];
        }, $this->identifiedEvents());
    }

    public function find(string $id): ?Event
    {
        foreach ($this->identifiedEvents() as $identifiedEvent) {
            if ($identifiedEvent['id'] === $id) {
                return $identifiedEvent['event'];
            }
        }

        return null;
    }

    /**
     * The registry identifier of a scheduled event, so its runs can be attributed to it.
     */
    public function idFor(Event $event): string
    {
        foreach ($this->identifiedEvents() as $identifiedEvent) {
            if ($identifiedEvent['event'] === $event) {
                return $identifiedEvent['id'];
            }
        }

        // A different instance of the same definition, e.g. from a freshly booted schedule.
        $fingerprint = $this->fingerprint($event);

        return hash('sha256', $fingerprint."\0".'1');
    }

    /**
     * Run a task now, outside the scheduler, raising the same events the scheduler does so the run is recorded.
     */
    public function run(string $id): void
    {
        $event = $this->find($id);

        if ($event === null) {
            throw new RuntimeException('The scheduled task is no longer available.');
        }

        $event->runInBackground = false;
        $this->events->dispatch(new ScheduledTaskStarting($event));
        $start = microtime(true);

        try {
            $event->run($this->container);

            $this->events->dispatch(new ScheduledTaskFinished($event, round(microtime(true) - $start, 2)));

            if ($event->exitCode != 0) {
                throw new RuntimeException('Scheduled task ['.$event->getSummaryForDisplay().'] failed with exit code ['.$event->exitCode.'].');
            }
        } catch (Throwable $exception) {
            $this->events->dispatch(new ScheduledTaskFailed($event, $exception, round(microtime(true) - $start, 2)));

            throw $exception;
        }
    }

    /**
     * @return list<array{id: string, event: Event}>
     */
    private function identifiedEvents(): array
    {
        $occurrences = [];
        $identifiedEvents = [];

        foreach ($this->schedule->events() as $event) {
            $fingerprint = $this->fingerprint($event);
            $occurrences[$fingerprint] = ($occurrences[$fingerprint] ?? 0) + 1;

            $identifiedEvents[] = [
                'id' => hash('sha256', $fingerprint."\0".$occurrences[$fingerprint]),
                'event' => $event,
            ];
        }

        return $identifiedEvents;
    }

    private function fingerprint(Event $event): string
    {
        return hash('sha256', implode("\0", [
            $event::class,
            $event->command ?? '',
            $event->getSummaryForDisplay(),
            $event->expression,
            $this->timezone($event),
            $event->description ?? '',
        ]));
    }

    /**
     * The most recent time at or before the given moment that the task was due.
     */
    private function lastDueDate(Event $event, Carbon $at): Carbon
    {
        return Carbon::instance(
            (new CronExpression($event->getExpression()))->getPreviousRunDate($at, 0, true, $this->timezone($event)),
        )->utc();
    }

    private function nextRunDate(Event $event, Carbon $now): Carbon
    {
        $nextRun = $event->nextRunDate($now);

        if (! $event->isRepeatable()) {
            return $nextRun;
        }

        $timezone = $this->timezone($event);
        $localNow = $now->copy()->setTimezone($timezone);
        $previousDueDate = $event->nextRunDate($localNow, -1, true);

        if (! $localNow->copy()->startOfMinute()->equalTo($previousDueDate)) {
            return $nextRun;
        }

        return $localNow
            ->endOfSecond()
            ->ceilSeconds((int) $event->repeatSeconds);
    }

    private function timezone(Event $event): string
    {
        if ($event->timezone instanceof DateTimeZone) {
            return $event->timezone->getName();
        }

        return $event->timezone ?? (string) config('app.timezone');
    }

    private function frequency(string $expression): string
    {
        $fields = preg_split('/\s+/', trim($expression));

        if (count($fields) !== 5) {
            return 'Cron: '.$expression;
        }

        [$minute, $hour, $dayOfMonth, $month, $dayOfWeek] = $fields;

        if ($minute === '*' && $hour === '*' && $dayOfMonth === '*' && $month === '*' && $dayOfWeek === '*') {
            return 'Every minute';
        }

        if (preg_match('/^\*\/(\d+)$/', $minute, $matches) === 1
            && $hour === '*'
            && $dayOfMonth === '*'
            && $month === '*'
            && $dayOfWeek === '*') {
            return 'Every '.$matches[1].' minutes';
        }

        if ($minute === '0' && $hour === '*' && $dayOfMonth === '*' && $month === '*' && $dayOfWeek === '*') {
            return 'Every hour';
        }

        if (ctype_digit($minute) && $hour === '*' && $dayOfMonth === '*' && $month === '*' && $dayOfWeek === '*') {
            return 'Hourly at minute '.$minute;
        }

        if (ctype_digit($minute)
            && ctype_digit($hour)
            && $dayOfMonth === '*'
            && $month === '*'
            && $dayOfWeek === '*') {
            return sprintf('Daily at %02d:%02d', (int) $hour, (int) $minute);
        }

        return 'Cron: '.$expression;
    }
}
