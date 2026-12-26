<?php

use App\Core\Domains\Idempotency\EventIdempotency;
use App\Domains\MinecraftServerEvents\Services\ServerEventIdempotency;
use App\Models\Server;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

function serverEventIdempotency(): ServerEventIdempotency
{
    return app(ServerEventIdempotency::class);
}

it('returns an array result as a 200 response without a replay header', function () {
    $server = Server::factory()->create();

    $response = serverEventIdempotency()->execute($server->getKey(), 'vote', 'evt_1', ['a' => 1], fn () => ['ok' => true]);

    expect($response->getStatusCode())->toBe(200);
    expect($response->getData(true))->toBe(['ok' => true]);
    expect($response->headers->has('X-Server-Event-Replayed'))->toBeFalse();
});

it('keeps the status and body of a JSON response result', function () {
    $server = Server::factory()->create();

    $response = serverEventIdempotency()->execute($server->getKey(), 'vote', 'evt_1', [], fn () => response()->json(['id' => 7], 201));

    expect($response->getStatusCode())->toBe(201);
    expect($response->getData(true))->toBe(['id' => 7]);
});

it('replays the original status and body with a replay header', function () {
    $server = Server::factory()->create();
    $runs = 0;
    $operation = function () use (&$runs) {
        $runs++;

        return response()->json(['id' => 7], 201);
    };
    serverEventIdempotency()->execute($server->getKey(), 'vote', 'evt_1', [], $operation);

    $response = serverEventIdempotency()->execute($server->getKey(), 'vote', 'evt_1', [], $operation);

    expect($runs)->toBe(1);
    expect($response->getStatusCode())->toBe(201);
    expect($response->getData(true))->toBe(['id' => 7]);
    expect($response->headers->get('X-Server-Event-Replayed'))->toBe('true');
});

it('scopes server events to the server the integer scope names', function () {
    $server = Server::factory()->create();

    serverEventIdempotency()->execute($server->getKey(), 'vote', 'evt_1', [], fn () => []);

    $this->assertDatabaseHas('event_receipts', [
        'provider' => 'server',
        'scope' => (string) $server->getKey(),
        'server_id' => $server->getKey(),
    ]);
});

it('maps a payload mismatch to a 409 HTTP exception', function () {
    $server = Server::factory()->create();
    serverEventIdempotency()->execute($server->getKey(), 'vote', 'evt_1', ['a' => 1], fn () => []);

    try {
        serverEventIdempotency()->execute($server->getKey(), 'vote', 'evt_1', ['a' => 2], fn () => []);
        $this->fail('Expected an HTTP exception.');
    } catch (HttpException $exception) {
        expect($exception->getStatusCode())->toBe(409);
        expect($exception->getMessage())->toBe('The event ID was already used with a different payload.');
    }
});

it('maps an unprocessed reservation to a 503 HTTP exception on execute', function () {
    $server = Server::factory()->create();
    serverEventIdempotency()->reserve($server->getKey(), 'vote', 'evt_1', []);

    try {
        serverEventIdempotency()->execute($server->getKey(), 'vote', 'evt_1', [], fn () => []);
        $this->fail('Expected an HTTP exception.');
    } catch (HttpException $exception) {
        expect($exception->getStatusCode())->toBe(503);
    }
});

it('returns no response for a new reservation', function () {
    $server = Server::factory()->create();

    $response = serverEventIdempotency()->reserve($server->getKey(), 'vote', 'evt_1', ['a' => 1]);

    expect($response)->toBeNull();
});

it('returns 202 with a processing header for a repeated unprocessed reservation', function () {
    $server = Server::factory()->create();
    serverEventIdempotency()->reserve($server->getKey(), 'vote', 'evt_1', ['a' => 1]);

    $response = serverEventIdempotency()->reserve($server->getKey(), 'vote', 'evt_1', ['a' => 1]);

    expect($response->getStatusCode())->toBe(202);
    expect($response->getData(true))->toBe(['status' => 'processing']);
    expect($response->headers->get('X-Server-Event-Processing'))->toBe('true');
    expect($response->headers->has('X-Server-Event-Replayed'))->toBeFalse();
});

it('replays the processed result for a repeated reservation', function () {
    $server = Server::factory()->create();
    serverEventIdempotency()->reserve($server->getKey(), 'vote', 'evt_1', ['a' => 1]);
    serverEventIdempotency()->executeReserved($server->getKey(), 'vote', 'evt_1', ['a' => 1], fn () => ['done' => true]);

    $response = serverEventIdempotency()->reserve($server->getKey(), 'vote', 'evt_1', ['a' => 1]);

    expect($response->getStatusCode())->toBe(200);
    expect($response->getData(true))->toBe(['done' => true]);
    expect($response->headers->get('X-Server-Event-Replayed'))->toBe('true');
});

it('maps a reservation payload mismatch to a 409 HTTP exception', function () {
    $server = Server::factory()->create();
    serverEventIdempotency()->reserve($server->getKey(), 'vote', 'evt_1', ['a' => 1]);

    expect(fn () => serverEventIdempotency()->reserve($server->getKey(), 'vote', 'evt_1', ['a' => 2]))
        ->toThrow(fn (HttpException $exception) => expect($exception->getStatusCode())->toBe(409));
});

it('maps a processing payload mismatch to a 409 HTTP exception', function () {
    $server = Server::factory()->create();
    serverEventIdempotency()->reserve($server->getKey(), 'vote', 'evt_1', ['a' => 1]);

    expect(fn () => serverEventIdempotency()->executeReserved($server->getKey(), 'vote', 'evt_1', ['a' => 2], fn () => []))
        ->toThrow(fn (HttpException $exception) => expect($exception->getStatusCode())->toBe(409));
});

it('recovers stale reservations for the server provider only', function () {
    $server = Server::factory()->create();
    $this->travelTo('2026-01-01 12:00:00');
    serverEventIdempotency()->reserve($server->getKey(), 'vote', 'evt_server', []);
    app(EventIdempotency::class)->reserve('stripe', 'platform', 'vote', 'evt_stripe', []);
    $this->travelTo('2026-01-01 13:00:00');

    $recovered = [];
    $count = serverEventIdempotency()->recoverStaleReservations('vote', function (object $receipt) use (&$recovered) {
        $recovered[] = $receipt->event_id;
    });

    expect($count)->toBe(1);
    expect($recovered)->toBe(['evt_server']);
    expect(DB::table('event_receipts')->where('event_id', 'evt_stripe')->value('updated_at'))->toBe('2026-01-01 12:00:00');
});
