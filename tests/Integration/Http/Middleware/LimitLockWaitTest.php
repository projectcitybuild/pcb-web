<?php

use App\Core\Domains\Idempotency\EventIdempotency;
use Illuminate\Support\Facades\DB;

const MINECRAFT_SERVER_REQUEST_TIMEOUT_SECONDS = 10;

it('gives up on a locked row before the Minecraft server stops waiting', function (string $method, string $path) {
    $this->withServerToken()->json($method, "http://api.localhost/v3/{$path}");

    $longestWait = DB::scalar('SELECT @@SESSION.innodb_lock_wait_timeout') * EventIdempotency::TRANSACTION_ATTEMPTS;
    expect($longestWait)->toBeLessThan(MINECRAFT_SERVER_REQUEST_TIMEOUT_SECONDS);
})->with([
    'server event' => ['POST', 'server/ingest/world-times'],
    'ban event' => ['POST', 'server/ingest/bans'],
]);

it('keeps the normal lock wait for requests that are not sent again after a failure', function (string $method, string $url) {
    $this->withServerToken()->json($method, $url);

    expect(DB::scalar('SELECT @@SESSION.innodb_lock_wait_timeout'))
        ->toBe(DB::scalar('SELECT @@GLOBAL.innodb_lock_wait_timeout'));
})->with([
    'end of a play session' => ['POST', 'http://api.localhost/v3/server/connection/end'],
    'web page' => ['GET', '/'],
]);
