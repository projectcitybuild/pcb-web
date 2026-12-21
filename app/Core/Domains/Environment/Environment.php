<?php

namespace App\Core\Domains\Environment;

final class Environment
{
    private function __construct() {}

    /**
     * An unrecognised APP_ENV is treated as production, so a misconfigured server never enables development behaviour.
     */
    public static function getLevel(): EnvironmentLevel
    {
        $rawValue = config('app.env', default: EnvironmentLevel::DEVELOPMENT->value);

        return EnvironmentLevel::tryFrom((string) $rawValue) ?? EnvironmentLevel::PRODUCTION;
    }

    public static function isLocalDev(): bool
    {
        return self::getLevel() == EnvironmentLevel::DEVELOPMENT;
    }

    public static function isTest(): bool
    {
        return self::getLevel() == EnvironmentLevel::TESTING;
    }

    public static function isStaging(): bool
    {
        return self::getLevel() == EnvironmentLevel::STAGING;
    }

    public static function isProduction(): bool
    {
        return self::getLevel() == EnvironmentLevel::PRODUCTION;
    }
}
