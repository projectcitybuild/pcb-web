<?php

use App\Core\Data\JobQueue;
use App\Domains\HealthCheck\Jobs\QueueWorkerHeartbeatJob;
use Illuminate\Http\Client\Request;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

function reportWorkersFor(JobQueue ...$queues): void
{
    foreach ($queues as $queue) {
        event(new Looping('redis', $queue->value));
    }
}

function runQueueHeartbeat(): void
{
    app()->call([new QueueWorkerHeartbeatJob, 'handle']);
}

it('pings the queue monitor when every queue has a live worker', function () {
    config(['healthcheck.checks.queue' => 'https://hc-ping.com/queue-token']);
    Http::fake([
        'https://hc-ping.com/queue-token' => Http::response(),
    ]);
    reportWorkersFor(...JobQueue::cases());

    runQueueHeartbeat();

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://hc-ping.com/queue-token');
});

it('counts a worker for each queue it serves', function () {
    config(['healthcheck.checks.queue' => 'https://hc-ping.com/queue-token']);
    Http::fake();
    event(new Looping('redis', implode(',', array_column(JobQueue::cases(), 'value'))));

    runQueueHeartbeat();

    Http::assertSentCount(1);
});

it('withholds the ping and names the queue when a worker is missing', function (JobQueue $missing) {
    config(['healthcheck.checks.queue' => 'https://hc-ping.com/queue-token']);
    Http::fake();
    Log::spy();
    reportWorkersFor(...array_filter(JobQueue::cases(), fn (JobQueue $queue): bool => $queue !== $missing));

    runQueueHeartbeat();

    Http::assertNothingSent();
    Log::shouldHaveReceived('error')
        ->withArgs(fn (string $message, array $context): bool => $context['queues'] === [$missing->value])
        ->once();
})->with(JobQueue::cases());

it('treats a silent worker as missing only after its longest job could have finished', function (
    JobQueue $silent,
    int $minutesSilent,
    int $expectedPings,
) {
    config(['healthcheck.checks.queue' => 'https://hc-ping.com/queue-token']);
    Http::fake();
    reportWorkersFor($silent);
    $this->travel($minutesSilent)->minutes();
    reportWorkersFor(...array_filter(JobQueue::cases(), fn (JobQueue $queue): bool => $queue !== $silent));

    runQueueHeartbeat();

    Http::assertSentCount($expectedPings);
})->with([
    'critical within its limit' => [JobQueue::CRITICAL, 6, 1],
    'critical past its limit' => [JobQueue::CRITICAL, 7, 0],
    'long-running within its limit' => [JobQueue::LONG_RUNNING, 64, 1],
    'long-running past its limit' => [JobQueue::LONG_RUNNING, 66, 0],
]);

it('does not ping when the queue monitor is not configured', function () {
    config(['healthcheck.checks.queue' => null]);
    Http::fake();
    reportWorkersFor(...JobQueue::cases());

    runQueueHeartbeat();

    Http::assertNothingSent();
});

it('fails on unsuccessful monitor responses without exposing the ping URL', function () {
    config(['healthcheck.checks.queue' => 'https://hc-ping.com/private-queue-token']);
    Http::fake([
        'https://hc-ping.com/private-queue-token' => Http::response(status: 500),
    ]);
    Sleep::fake();
    reportWorkersFor(...JobQueue::cases());

    expect(fn () => runQueueHeartbeat())
        ->toThrow(RuntimeException::class, 'HTTP status 500');

    Http::assertSentCount(3);
});
