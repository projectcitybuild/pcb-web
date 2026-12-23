<?php

namespace App\Domains\MinecraftServerEvents\Services;

use App\Core\Domains\Idempotency\Http\HttpEventIdempotency;

/**
 * Idempotent ingestion of server events, scoped to the authenticated server.
 */
class ServerEventIdempotency extends HttpEventIdempotency
{
    protected function provider(): string
    {
        return 'server';
    }

    protected function headerPrefix(): string
    {
        return 'X-Server-Event';
    }
}
