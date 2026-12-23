# Queues and Scheduled Tasks

Work that doesn't need to finish during a web request runs in the background. There are two kinds:

- **Queued jobs** run once, as soon as a worker is free. Sending an email is an example.
- **Scheduled tasks** run at set times, such as expiring bans.

Both use Laravel's standard features. This page covers what we've added: several queues, a convention for scheduling tasks, and an admin page that shows what ran.

## Choosing a queue

Jobs are split between queues so that slow work can't hold up urgent work. Each queue has its own worker process, so 10,000 bulk jobs won't delay a password reset email.

The queues are defined in the `JobQueue` enum:

| Queue | Use it for | Example |
|---|---|---|
| `CRITICAL` | Urgent work that affects security or correctness | Bans, payments, password resets |
| `INTERACTIVE` | Quick work that a user is waiting for | Most emails, player syncs |
| `DEFAULT` | Everything else | Discord notifications |
| `BULK` | Large amounts of work | Sending mail to every player |
| `MAINTENANCE` | Cleanup and recovery | Pruning old data |
| `LONG_RUNNING` | Work that takes minutes | Tasks started from the admin area |

Set the queue in the job's constructor:

```php-inline
public function __construct()
{
    $this->onQueue(JobQueue::BULK->value);
}
```

Notifications can use a different queue for each channel, through `viaQueues()`.

### Timeouts and retries

Unless the job says otherwise, it's tried 3 times with no delay between tries. If it calls another service, set `$tries` and `$backoff` so that a short outage doesn't use up every try. `SyncDiscordRoleJob` is a good example.

A job is stopped after 90 seconds, or after an hour on `LONG_RUNNING`. Split up longer work where you can.

!!! warning

    Don't raise a job's `$timeout` to 120 seconds or more on the normal queues. After 120 seconds, Redis assumes that the worker died and gives the job to another one, so it would run twice.

    `LONG_RUNNING` avoids this because its worker uses a separate connection, `redis-long-running`, with a longer limit. You don't need to choose that connection when you dispatch a job. Setting the queue is enough.

## Scheduling a task

Each domain schedules its own tasks in its service provider, using the `SchedulesTasks` trait. There is no central list in the code.

```php-inline
final class CurrencyServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    public function boot(): void
    {
        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->command('currency:check', 'Check in-game currency balances')
                ->withoutOverlapping()
                ->daily();
        });
    }
}
```

The second argument is a title for the admin page. It's required, and a test checks that every task has one. The rest is Laravel's normal scheduling API.

There are two ways to schedule work:

- `command()` runs an Artisan command inside the scheduler. Tasks that are due together run one after another, so keep these quick.
- `job()` only queues a job, and a worker does the work. Prefer this for anything slow.

To see every task, run `php artisan schedule:list` or open the admin page.

## The background jobs page

Admins can open `/audit/background-jobs` to see what has been running:

| Tab | Shows |
|---|---|
| Overview | Current problems, how busy each queue is, and recent failures |
| Runs | Every job that was queued, with its status. Failed jobs can be retried here |
| Jobs | Statistics for each type of job |
| Scheduled tasks | When each task last ran and will next run, with a **Queue now** button |

**Queue now** runs the task as a job on `LONG_RUNNING`, so it starts once that worker is free.

These warnings are the ones you're most likely to see:

| Warning | Meaning |
|---|---|
| Stopped making progress | A job has been running for over 15 minutes or waiting for over 30. The worker probably crashed, or isn't running |
| Jobs have waited | The oldest job in a queue has waited over 5 minutes, so its worker isn't keeping up |
| Missed | A scheduled task didn't start within 5 minutes of its due time. The scheduler may be down |

History is kept for one month. The page doesn't show a job's full error, so check the application logs for that.

To show extra details about a job, such as which user it was for, implement `DescribesBackgroundJob`.

## Things to watch for

- **Restart workers after changing code.** Workers load the code once, when they start. Locally, run `php artisan queue:restart` if your change seems to have no effect.
- **A new queue needs a worker.** Adding a case to `JobQueue` isn't enough. Without a matching service in `.docker/compose.yaml`, its jobs wait forever. Production is deployed from the pcb-infra repository, so check there too.
- **Long jobs can look stuck.** The 15 minute warning applies to every queue, including `LONG_RUNNING`, where jobs may run for an hour.
- **The queue healthcheck covers one worker.** The [Healthchecks.io](../deployment/production-deployment.md#healthchecksio) heartbeat runs on `MAINTENANCE`. If another worker stops, only the background jobs page shows it.
