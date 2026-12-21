<?php

use App\Core\Data\JobQueue;

it('strips Redis queue key prefixes from a queue name', function (string $queue, string $expected) {
    expect(JobQueue::normalize($queue))->toBe($expected);
})->with([
    'plain name' => ['critical', 'critical'],
    'queue prefix' => ['queue:critical', 'critical'],
    'queues prefix' => ['queues:bulk', 'bulk'],
    'repeated prefixes' => ['queues:queue:maintenance', 'maintenance'],
    'unknown queue' => ['queues:custom', 'custom'],
]);

it('labels a queue for display', function (?string $queue, string $expected) {
    expect(JobQueue::labelFor($queue))->toBe($expected);
})->with([
    'known queue' => ['interactive', 'Interactive'],
    'prefixed known queue' => ['queues:critical', 'Critical'],
    'no queue' => [null, 'Default'],
    'unknown queue' => ['queues:custom', 'custom'],
]);
