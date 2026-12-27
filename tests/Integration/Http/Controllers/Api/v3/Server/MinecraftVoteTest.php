<?php

use App\Domains\MinecraftPlayers\Jobs\FetchPlayerAliasJob;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftVote;
use App\Models\ServerToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

/**
 * @return array{event_id: string, event_type: string, payload: array<string, mixed>}
 */
function minecraftVoteEnvelope(array $payloadOverrides = [], string $eventId = '8a59bca2-3904-4a12-a146-0f73499e786d'): array
{
    return [
        'event_id' => $eventId,
        'event_type' => 'minecraft.vote',
        'payload' => array_replace([
            'player_uuid' => '069a79f444e94726a5befca90e38aaf5',
            'service_name' => 'ExampleVoteSite',
            'address' => '203.0.113.10',
            'timestamp' => 1735689600123,
        ], $payloadOverrides),
    ];
}

it('returns 401 without a server token and records no vote', function () {
    $this->postJson('http://api.localhost/v3/server/ingest/votes', minecraftVoteEnvelope())
        ->assertUnauthorized();

    $this->assertDatabaseCount(MinecraftVote::class, 0);
    $this->assertDatabaseCount('event_receipts', 0);
});

it('returns 422 when the event envelope is missing', function () {
    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/ingest/votes', minecraftVoteEnvelope()['payload'])
        ->assertInvalid(['event_id', 'event_type', 'payload']);

    $this->assertDatabaseCount(MinecraftVote::class, 0);
});

it('returns 422 when the envelope names a different event type', function () {
    $envelope = [...minecraftVoteEnvelope(), 'event_type' => 'minecraft.player_kill'];

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/ingest/votes', $envelope)
        ->assertInvalid(['event_type']);

    $this->assertDatabaseCount(MinecraftVote::class, 0);
});

it('returns 422 when required vote fields are missing', function () {
    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/ingest/votes', [
            ...minecraftVoteEnvelope(),
            'payload' => ['unexpected' => 'value'],
        ])
        ->assertInvalid(['player_uuid', 'service_name', 'address', 'timestamp']);

    $this->assertDatabaseCount(MinecraftVote::class, 0);
    $this->assertDatabaseCount('event_receipts', 0);
});

it('returns 422 for a non-integer timestamp without recording a vote or receipt', function () {
    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/ingest/votes', minecraftVoteEnvelope(['timestamp' => 'not-a-timestamp']))
        ->assertInvalid(['timestamp']);

    $this->assertDatabaseCount(MinecraftVote::class, 0);
    $this->assertDatabaseCount('event_receipts', 0);
});

it('stores the vote, updates the player alias and records the response receipt', function () {
    $this->freezeTime(function ($receivedAt) {
        $serverToken = ServerToken::factory()->create();
        $player = MinecraftPlayer::factory()->create(['alias' => 'PreviousName']);

        $response = $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/votes', minecraftVoteEnvelope([
                'player_uuid' => $player->uuid,
                'username' => 'PlayerOne',
                'additional_data' => 'dm90ZS1tZXRhZGF0YQ==',
            ]));

        $vote = MinecraftVote::query()->sole();
        $response->assertCreated()
            ->assertExactJson(['id' => $vote->id])
            ->assertHeaderMissing('X-Server-Event-Replayed');
        $this->assertDatabaseHas(MinecraftVote::class, [
            'id' => $vote->id,
            'player_id' => $player->id,
            'event_id' => '8a59bca2-3904-4a12-a146-0f73499e786d',
            'service_name' => 'ExampleVoteSite',
            'address' => '203.0.113.10',
            'source_timestamp' => 1735689600123,
            'voted_at' => '2025-01-01 00:00:00',
            'additional_data' => 'dm90ZS1tZXRhZGF0YQ==',
            'created_at' => $receivedAt,
        ]);
        $this->assertDatabaseHas(MinecraftPlayer::class, ['id' => $player->id, 'alias' => 'PlayerOne']);
        $this->assertDatabaseHas('event_receipts', [
            'provider' => 'server',
            'scope' => (string) $serverToken->server_id,
            'server_id' => $serverToken->server_id,
            'event_type' => 'minecraft.vote',
            'event_id' => '8a59bca2-3904-4a12-a146-0f73499e786d',
            'response_status' => 201,
        ]);
    });
});

it('creates an unknown player without an alias when the username is omitted', function () {
    Queue::fake([FetchPlayerAliasJob::class]);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/ingest/votes', minecraftVoteEnvelope([
            'player_uuid' => '069a79f4-44e9-4726-a5be-fca90e38aaf5',
        ]))
        ->assertCreated();

    $player = MinecraftPlayer::query()->where('uuid', '069a79f444e94726a5befca90e38aaf5')->sole();
    expect($player->alias)->toBeNull();
    $this->assertDatabaseHas(MinecraftVote::class, ['player_id' => $player->id]);
    Queue::assertPushed(FetchPlayerAliasJob::class, 1);
});

it('replays the original response for a retried event without recording another vote', function () {
    Queue::fake([FetchPlayerAliasJob::class]);
    $serverToken = ServerToken::factory()->create();
    $first = $this->withServerToken($serverToken)
        ->postJson('http://api.localhost/v3/server/ingest/votes', minecraftVoteEnvelope())
        ->assertCreated();

    $this->withServerToken($serverToken)
        ->postJson('http://api.localhost/v3/server/ingest/votes', minecraftVoteEnvelope())
        ->assertCreated()
        ->assertExactJson(['id' => $first->json('id')])
        ->assertHeader('X-Server-Event-Replayed', 'true');

    $this->assertDatabaseCount(MinecraftVote::class, 1);
    $this->assertDatabaseCount('event_receipts', 1);
    Queue::assertPushed(FetchPlayerAliasJob::class, 1);
});

it('returns 409 for a retried event ID with a different payload and keeps the original vote', function () {
    Queue::fake([FetchPlayerAliasJob::class]);
    $serverToken = ServerToken::factory()->create();
    $this->withServerToken($serverToken)
        ->postJson('http://api.localhost/v3/server/ingest/votes', minecraftVoteEnvelope())
        ->assertCreated();

    $this->withServerToken($serverToken)
        ->postJson('http://api.localhost/v3/server/ingest/votes', minecraftVoteEnvelope(['service_name' => 'DifferentVoteSite']))
        ->assertConflict()
        ->assertJsonPath('message', 'The event ID was already used with a different payload.');

    $this->assertDatabaseCount(MinecraftVote::class, 1);
    $this->assertDatabaseHas(MinecraftVote::class, ['service_name' => 'ExampleVoteSite']);
});

it('returns 503 without recording another vote while the original result is not stored', function () {
    Queue::fake([FetchPlayerAliasJob::class]);
    $serverToken = ServerToken::factory()->create();
    $this->withServerToken($serverToken)
        ->postJson('http://api.localhost/v3/server/ingest/votes', minecraftVoteEnvelope())
        ->assertCreated();
    DB::table('event_receipts')->update(['response_body' => null, 'response_status' => null]);

    $this->withServerToken($serverToken)
        ->postJson('http://api.localhost/v3/server/ingest/votes', minecraftVoteEnvelope())
        ->assertServiceUnavailable()
        ->assertJsonPath('message', 'The original event result is not available yet.');

    $this->assertDatabaseCount(MinecraftVote::class, 1);
});

it('returns the existing vote when another server sends the same event ID', function () {
    Queue::fake([FetchPlayerAliasJob::class]);
    $firstServerToken = ServerToken::factory()->create();
    $secondServerToken = ServerToken::factory()->create();
    $first = $this->withServerToken($firstServerToken)
        ->postJson('http://api.localhost/v3/server/ingest/votes', minecraftVoteEnvelope())
        ->assertCreated();

    $this->withServerToken($secondServerToken)
        ->postJson('http://api.localhost/v3/server/ingest/votes', minecraftVoteEnvelope())
        ->assertOk()
        ->assertExactJson(['id' => $first->json('id')])
        ->assertHeaderMissing('X-Server-Event-Replayed');

    $this->assertDatabaseCount(MinecraftVote::class, 1);
    $this->assertDatabaseHas('event_receipts', ['server_id' => $firstServerToken->server_id, 'response_status' => 201]);
    $this->assertDatabaseHas('event_receipts', ['server_id' => $secondServerToken->server_id, 'response_status' => 200]);
});
