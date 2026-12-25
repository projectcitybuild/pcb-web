<?php

namespace App\Http\Data\Api\v3\Server;

use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * Describes the evidence of a security alert for the API contract. Requests are not validated against it.
 */
#[SchemaName('SecurityAlertEvidence')]
final class SecurityAlertEvidenceData extends Data
{
    public function __construct(
        /** @var list<SecurityAlertFindingData> */
        public array $findings,
        public Optional|bool $truncated,
        public Optional|int $included_findings,
        public Optional|int $total_findings,
        public Optional|int $omitted_findings,
        public Optional|bool $connection_flagged,
    ) {}
}
