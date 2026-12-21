<?php

namespace App\Domains\MinecraftEventBus\UseCases;

use App\Models\Server;
use App\Models\ServerToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PostEventToServer
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>|null  $loggedPayload  A summary to log in place of a large payload
     */
    public function send(
        Server $server,
        string $path,
        array $payload,
        int $connectTimeoutSeconds = 10,
        int $timeoutSeconds = 30,
        ?array $loggedPayload = null,
    ): void {
        $token = $this->getServerToken($server);
        if ($token === null) {
            Log::warning('Minecraft server event was skipped because no server token is configured.', [
                'server_id' => $server->id,
            ]);
            return;
        }

        $url = $this->getServerAddress($server).'/'.$path;

        Log::info('Sending event to Minecraft server', [
            'server' => $server,
            'url' => $path,
            'payload' => $loggedPayload ?? $payload,
        ]);

        $response = Http::withToken($token->token)
            ->connectTimeout($connectTimeoutSeconds)
            ->timeout($timeoutSeconds)
            ->acceptJson()
            ->post($url, $payload);

        Log::debug('Received response', ['response' => $response]);

        // Fail the job on an error response so the queue retries the event instead of treating it as delivered.
        $response->throw();
    }

    private function getServerAddress(Server $server): string
    {
        $address = 'http://'.$server->ip;
        if (! empty($server->web_port)) {
            $address .= ':'.$server->web_port;
        }
        return $address;
    }

    private function getServerToken(Server $server): ?ServerToken
    {
        return ServerToken::where('server_id', $server->id)->first();
    }
}
