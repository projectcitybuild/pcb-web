<?php

namespace Tests\Integration\Console;

/**
 * Parallel test processes share bootstrap/cache, and would load the cached routes while this test runs.
 */
beforeEach(function () {
    $this->routesCachePath = sys_get_temp_dir().'/routes-'.getmypid().'.php';
    $_SERVER['APP_ROUTES_CACHE'] = $this->routesCachePath;
});

afterEach(function () {
    $this->artisan('route:clear')->run();

    unset($_SERVER['APP_ROUTES_CACHE']);
});

it('caches the application routes', function () {
    $this->artisan('route:cache')
        ->assertExitCode(0)
        ->run();

    expect($this->routesCachePath)->toBeFile();
});
