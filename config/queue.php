<?php

use App\Core\Data\JobQueue;
use App\Core\Domains\Scheduling\Jobs\RunScheduledTask;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Queue Connection Name
    |--------------------------------------------------------------------------
    |
    | Laravel's queue API supports an assortment of back-ends via a single
    | API, giving you convenient access to each back-end using the same
    | syntax for every one. Here you may define a default connection.
    |
    */

    'default' => env('QUEUE_CONNECTION', 'sync'),

    /*
    |--------------------------------------------------------------------------
    | Queue Connections
    |--------------------------------------------------------------------------
    |
    | Here you may configure the connection information for each server that
    | is used by your application. A default configuration has been added
    | for each back-end shipped with Laravel. You are free to add more.
    |
    | Each retry_after must be longer than the --timeout of the workers that use
    | the connection. Otherwise a slow job is run again while still running.
    |
    | Drivers: "sync", "database", "beanstalkd", "sqs", "redis", "null"
    |
    */

    'connections' => [

        'sync' => [
            'driver' => 'sync',
        ],

        'database' => [
            'driver' => 'database',
            'table' => 'jobs',
            'queue' => JobQueue::DEFAULT->value,
            'retry_after' => 120,
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
            'queue' => env('REDIS_QUEUE', JobQueue::DEFAULT->value),
            'retry_after' => 120,
            'block_for' => null,
        ],

        // Only used by the worker of the `long-running` queue. Redis applies the retry_after of the connection that
        // reserves a job, so jobs are still dispatched through the default connection.
        'redis-long-running' => [
            'driver' => 'redis',
            'connection' => 'default',
            'queue' => JobQueue::LONG_RUNNING->value,
            'retry_after' => RunScheduledTask::TIMEOUT_SECONDS + 60,
            'block_for' => null,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Failed Queue Jobs
    |--------------------------------------------------------------------------
    |
    | These options configure the behavior of failed queue job logging so you
    | can control which database and table are used to store the jobs that
    | have failed. You may change them to any database / table you wish.
    |
    */

    'failed' => [
        'driver' => env('QUEUE_FAILED_DRIVER', 'database-uuids'),
        'database' => env('DB_CONNECTION', 'mysql'),
        'table' => 'failed_jobs',
    ],

];
