<?php

namespace App\Domains\BackgroundJobs;

use Illuminate\Console\Events\ScheduledBackgroundTaskFinished;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskSkipped;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobRetryRequested;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

class BackgroundJobsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One recorder per process, so a task's later events find the run its start recorded.
        $this->app->singleton(ScheduledTaskRunRecorder::class);
    }

    public function boot(): void
    {
        Queue::createPayloadUsing(
            static fn (string $connectionName, ?string $queue, array $payload): array => app(BackgroundJobRunTracker::class)
                ->creatingPayload($connectionName, $queue, $payload),
        );

        Queue::before(
            static fn (JobProcessing $event) => app(BackgroundJobRunTracker::class)->processing($event->job),
        );

        Queue::after(
            static fn (JobProcessed $event) => app(BackgroundJobRunTracker::class)->processed($event->job),
        );

        Event::listen(
            JobExceptionOccurred::class,
            static fn (JobExceptionOccurred $event) => app(BackgroundJobRunTracker::class)->exceptionOccurred($event->job),
        );

        Event::listen(
            JobFailed::class,
            static fn (JobFailed $event) => app(BackgroundJobRunTracker::class)->failed($event->job, $event->exception),
        );

        Event::listen(
            JobRetryRequested::class,
            static fn (JobRetryRequested $event) => app(BackgroundJobRunTracker::class)->retryRequested($event->job),
        );

        Event::listen(
            ScheduledTaskStarting::class,
            static fn (ScheduledTaskStarting $event) => app(ScheduledTaskRunRecorder::class)->starting($event->task),
        );

        Event::listen(
            ScheduledTaskFinished::class,
            static fn (ScheduledTaskFinished $event) => app(ScheduledTaskRunRecorder::class)->finished($event->task),
        );

        Event::listen(
            ScheduledTaskFailed::class,
            static fn (ScheduledTaskFailed $event) => app(ScheduledTaskRunRecorder::class)->failed($event->task, $event->exception),
        );

        Event::listen(
            ScheduledBackgroundTaskFinished::class,
            static fn (ScheduledBackgroundTaskFinished $event) => app(ScheduledTaskRunRecorder::class)->backgroundFinished($event->task),
        );

        Event::listen(
            ScheduledTaskSkipped::class,
            static fn (ScheduledTaskSkipped $event) => app(ScheduledTaskRunRecorder::class)->skipped($event->task),
        );
    }
}
