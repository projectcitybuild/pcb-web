<?php

use App\Domains\MinecraftEventBus\UseCases\PostEventToServer;
use App\Models\Server;
use App\Models\ServerToken;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

it('posts the payload as JSON to the server web port with its token', function () {
    $server = Server::factory()->create([
        'ip' => '192.168.0.1',
        'port' => '25565',
        'web_port' => '8080',
    ]);
    ServerToken::factory()->create([
        'server_id' => $server->id,
        'token' => 'server-token-123',
    ]);
    Http::fake([
        'http://192.168.0.1:8080/events/player/sync' => Http::response(),
    ]);

    (new PostEventToServer)->send(
        server: $server,
        path: 'events/player/sync',
        payload: ['uuid' => '069a79f444e94726a5befca90e38aaf5'],
    );

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'http://192.168.0.1:8080/events/player/sync'
        && $request->hasHeader('Authorization', 'Bearer server-token-123')
        && $request->hasHeader('Accept', 'application/json')
        && $request->data() === ['uuid' => '069a79f444e94726a5befca90e38aaf5']);
});

it('skips sending an event and warns when the server has no token', function () {
    Http::fake();
    Log::spy();
    $server = Server::factory()->create([
        'ip' => '192.168.0.1',
        'web_port' => '8080',
    ]);

    (new PostEventToServer)->send(
        server: $server,
        path: 'events/player/sync',
        payload: ['uuid' => '069a79f444e94726a5befca90e38aaf5'],
    );

    Http::assertNothingSent();
    Log::shouldHaveReceived('warning')
        ->with('Minecraft server event was skipped because no server token is configured.', [
            'server_id' => $server->id,
        ])
        ->once();
});

it('throws when the server responds with an error so the job is retried', function (int $status) {
    $server = Server::factory()->create(['ip' => '192.168.0.1', 'web_port' => '8080']);
    ServerToken::factory()->create(['server_id' => $server->id]);
    Http::fake([
        'http://192.168.0.1:8080/events/player/sync' => Http::response(status: $status),
    ]);

    expect(fn () => (new PostEventToServer)->send(
        server: $server,
        path: 'events/player/sync',
        payload: [],
    ))->toThrow(RequestException::class);
})->with([
    'client error' => [401],
    'server error' => [503],
]);
