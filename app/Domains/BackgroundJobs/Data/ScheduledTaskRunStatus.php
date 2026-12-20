<?php

namespace App\Domains\BackgroundJobs\Data;

enum ScheduledTaskRunStatus: string
{
    case RUNNING = 'running';
    case SUCCEEDED = 'succeeded';
    case FAILED = 'failed';
}
