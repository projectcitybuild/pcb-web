<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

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
});
