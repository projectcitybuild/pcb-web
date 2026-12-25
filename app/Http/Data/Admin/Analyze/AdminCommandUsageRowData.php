<?php

namespace App\Http\Data\Admin\Analyze;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

final class AdminCommandUsageRowData extends Data
{
    public function __construct(
        public string $command,
        public int $executions,
        public int $players,
        public int $opExecutions,
        public int $failures,
        public string $lastUsedAt,
    ) {}

    public static function fromRow(object $row): self
    {
        return new self(
            command: $row->command_root,
            executions: (int) $row->executions,
            players: (int) $row->players,
            opExecutions: (int) $row->op_executions,
            failures: (int) $row->failures,
            lastUsedAt: CarbonImmutable::parse($row->last_used_at, 'UTC')->toIso8601String(),
        );
    }
}
