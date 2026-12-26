<?php

namespace App\Http\Middleware;

use App\Core\Domains\Idempotency\EventIdempotency;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Makes queries of this request give up quickly on a row that another transaction has locked.
 *
 * A Minecraft server stops waiting for a response after 10 seconds and sends the event again. The database's default
 * wait is longer than that, so repeated requests would pile up behind one lock.
 *
 * Use this only for events that the server sends again after a failure. Anything else would be lost.
 */
class LimitLockWait
{
    /**
     * The limit of a single wait. A request stuck on one lock waits this long in each of the
     * EventIdempotency::TRANSACTION_ATTEMPTS, and together those must stay below 10 seconds.
     *
     * @see EventIdempotency::TRANSACTION_ATTEMPTS
     */
    private const int SECONDS = 3;

    public function handle(Request $request, Closure $next): mixed
    {
        // This lasts as long as the connection, which PHP-FPM closes after the request
        DB::statement('SET SESSION innodb_lock_wait_timeout = '.self::SECONDS);

        return $next($request);
    }
}
