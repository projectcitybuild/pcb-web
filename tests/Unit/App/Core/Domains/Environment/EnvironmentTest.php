<?php

namespace Tests\Unit\App\Core\Domains\Environment;

use App\Core\Domains\Environment\Environment;
use App\Core\Domains\Environment\EnvironmentLevel;

it('identifies the configured environment', function (string $appEnv, EnvironmentLevel $level, array $predicates) {
    config(['app.env' => $appEnv]);

    expect(Environment::getLevel())->toBe($level)
        ->and([
            'production' => Environment::isProduction(),
            'staging' => Environment::isStaging(),
            'testing' => Environment::isTest(),
            'local' => Environment::isLocalDev(),
        ])->toBe($predicates);
})->with([
    'production' => ['production', EnvironmentLevel::PRODUCTION, ['production' => true, 'staging' => false, 'testing' => false, 'local' => false]],
    'staging' => ['staging', EnvironmentLevel::STAGING, ['production' => false, 'staging' => true, 'testing' => false, 'local' => false]],
    'testing' => ['testing', EnvironmentLevel::TESTING, ['production' => false, 'staging' => false, 'testing' => true, 'local' => false]],
    'local development' => ['local', EnvironmentLevel::DEVELOPMENT, ['production' => false, 'staging' => false, 'testing' => false, 'local' => true]],
    'unrecognised environment' => ['prod-eu', EnvironmentLevel::PRODUCTION, ['production' => true, 'staging' => false, 'testing' => false, 'local' => false]],
]);
