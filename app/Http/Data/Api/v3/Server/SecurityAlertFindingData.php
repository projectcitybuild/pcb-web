<?php

namespace App\Http\Data\Api\v3\Server;

use App\Domains\SecurityAlerts\Data\SecurityAlertSeverity;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * Describes one finding of a security alert for the API contract. Requests are not validated against it.
 */
#[SchemaName('SecurityAlertFinding')]
final class SecurityAlertFindingData extends Data
{
    public function __construct(
        public string $rule_identifier,
        public Optional|SecurityAlertSeverity $severity,
        public string $explanation,
        public string $location,
        public string $item_fingerprint,
        /** @var array<string, string> */
        public array $item_metadata,
        public string $evidence,
    ) {}
}
