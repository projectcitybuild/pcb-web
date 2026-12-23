<?php

namespace App\Core\Data;

use App\Core\Domains\Scheduling\Jobs\RunScheduledTask;

enum JobQueue: string
{
    // Time-sensitive operations that directly affect correctness or security.
    case CRITICAL = 'critical';

    // Short operations initiated by users or expected to complete quickly.
    case INTERACTIVE = 'interactive';

    // Normal asynchronous application work.
    case DEFAULT = 'default';

    // High-volume operations that can take time and should not interfere with interactive workloads.
    case BULK = 'bulk';

    // Periodic housekeeping and recovery operations.
    case MAINTENANCE = 'maintenance';

    // Operations that can take many minutes, such as backups. Has its own worker with a longer timeout.
    case LONG_RUNNING = 'long-running';

    public function label(): string
    {
        return match ($this) {
            self::CRITICAL => 'Critical',
            self::INTERACTIVE => 'Interactive',
            self::DEFAULT => 'Default',
            self::BULK => 'Bulk',
            self::MAINTENANCE => 'Maintenance',
            self::LONG_RUNNING => 'Long running',
        };
    }

    /**
     * How long a job may run before its worker stops it. Must match the worker's --timeout in .docker/compose.yaml.
     */
    public function timeoutSeconds(): int
    {
        return match ($this) {
            self::LONG_RUNNING => RunScheduledTask::TIMEOUT_SECONDS,
            default => 90,
        };
    }

    public static function normalize(string $queue): string
    {
        while (str_starts_with($queue, 'queues:') || str_starts_with($queue, 'queue:')) {
            $queue = substr($queue, str_starts_with($queue, 'queues:') ? 7 : 6);
        }

        return $queue;
    }

    public static function labelFor(?string $queue): string
    {
        if ($queue === null) {
            return self::DEFAULT->label();
        }

        $queue = self::normalize($queue);

        return self::tryFrom($queue)?->label() ?? $queue;
    }
}
