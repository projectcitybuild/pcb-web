<?php

namespace App\Core\Domains\Idempotency\Jobs;

use App\Core\Data\JobQueue;
use App\Core\Domains\Idempotency\EventIdempotency;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class PruneEventReceiptsJob implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->onQueue(JobQueue::MAINTENANCE->value);
    }

    public function handle(EventIdempotency $idempotency): void
    {
        $idempotency->pruneCompleted();
    }
}
