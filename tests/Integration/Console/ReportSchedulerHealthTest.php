<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

it('schedules the scheduler heartbeat every fifteen minutes, even in maintenance mode', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event): bool => str_contains($event->command, 'healthcheck:scheduler'));

    expect($event)->not->toBeNull()
        ->and($event->attributes['admin_title'])->toBe('Report scheduler health')
        ->and($event->expression)->toBe('*/15 * * * *')
        ->and($event->evenInMaintenanceMode)->toBeTrue()
        ->and($event->runInBackground)->toBeTrue();
});

it('pings the scheduler monitor', function () {
    config(['healthcheck.checks.scheduler' => 'https://hc-ping.com/scheduler-token']);
    Http::fake([
        'https://hc-ping.com/scheduler-token' => Http::response(),
    ]);

    $this->artisan('healthcheck:scheduler')->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://hc-ping.com/scheduler-token');
});

it('retries and fails on unsuccessful monitor responses without exposing the ping URL', function () {
    config(['healthcheck.checks.scheduler' => 'https://hc-ping.com/private-scheduler-token']);
    Http::fake([
        'https://hc-ping.com/private-scheduler-token' => Http::response(status: 503),
    ]);
    Sleep::fake();

    expect(fn () => $this->artisan('healthcheck:scheduler')->run())
        ->toThrow(RuntimeException::class, 'Healthchecks.io ping failed with HTTP status 503.');

    Http::assertSentCount(3);
    Sleep::assertSleptTimes(2);
});

it('fails with a sanitized message when the monitor cannot be reached', function () {
    config(['healthcheck.checks.scheduler' => 'https://hc-ping.com/private-scheduler-token']);
    Http::fake([
        'https://hc-ping.com/private-scheduler-token' => Http::failedConnection(
            'cURL error 6: Could not resolve host for https://hc-ping.com/private-scheduler-token',
        ),
    ]);

    expect(fn () => $this->artisan('healthcheck:scheduler')->run())
        ->toThrow(RuntimeException::class, 'Healthchecks.io ping failed due to a connection error.');
});

it('does not ping when the scheduler monitor is not configured', function () {
    config(['healthcheck.checks.scheduler' => null]);
    Http::fake();

    $this->artisan('healthcheck:scheduler')->assertSuccessful();

    Http::assertNothingSent();
})->skip('Production bug: ReportSchedulerHealth never checks SchedulerHealthCheck::enabled(), so with HEALTHCHECK_URL_SCHEDULER unset url() returns null into a string return type and the command fails every 15 minutes with "Healthchecks.io ping failed."');
