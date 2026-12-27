<?php

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerKill;
use App\Models\ServerToken;
use Illuminate\Support\Facades\DB;

/**
 * @return array{event_id: string, event_type: string, payload: array<string, mixed>}
 */
function minecraftPlayerKillEnvelope(MinecraftPlayer $attacker, MinecraftPlayer $victim, array $payloadOverrides = []): array
{
    return [
        'event_id' => '3f0c1c55-7d0f-4c3e-9a0b-2f6c1f7a9e21',
        'event_type' => 'minecraft.player_kill',
        'payload' => array_replace([
            'attacker_uuid' => $attacker->uuid,
            'victim_uuid' => $victim->uuid,
            'weapon' => 'minecraft:diamond_sword',
            'killed_at' => '2026-12-02T16:30:00Z',
        ], $payloadOverrides),
    ];
}

describe('authentication and validation', function () {
    it('returns 401 without a server token and records no kill', function () {
        $attacker = MinecraftPlayer::factory()->create();
        $victim = MinecraftPlayer::factory()->create();

        $this->postJson('http://api.localhost/v3/server/ingest/kills', minecraftPlayerKillEnvelope($attacker, $victim))
            ->assertUnauthorized();

        $this->assertDatabaseCount(MinecraftPlayerKill::class, 0);
    });

    it('returns 422 for a legacy kills batch without an event envelope', function () {
        $attacker = MinecraftPlayer::factory()->create();
        $victim = MinecraftPlayer::factory()->create();

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/kills', [
                'kills' => [[
                    'event_id' => '3f0c1c55-7d0f-4c3e-9a0b-2f6c1f7a9e21',
                    'attacker_uuid' => $attacker->uuid,
                    'victim_uuid' => $victim->uuid,
                    'killed_at' => '2026-12-02T16:30:00Z',
                ]],
            ])
            ->assertInvalid(['event_id', 'event_type', 'payload']);

        $this->assertDatabaseCount(MinecraftPlayerKill::class, 0);
    });

    it('returns 422 for invalid kill fields', function (array $payloadOverrides, string $invalidField) {
        $attacker = MinecraftPlayer::factory()->create();
        $victim = MinecraftPlayer::factory()->create();

        $this->withServerToken()
            ->postJson(
                'http://api.localhost/v3/server/ingest/kills',
                minecraftPlayerKillEnvelope($attacker, $victim, $payloadOverrides),
            )
            ->assertInvalid([$invalidField]);

        $this->assertDatabaseCount(MinecraftPlayerKill::class, 0);
        $this->assertDatabaseCount('event_receipts', 0);
    })->with([
        'invalid attacker UUID' => [['attacker_uuid' => 'invalid'], 'kills.0.attacker_uuid'],
        'invalid timestamp' => [['killed_at' => 'not-a-timestamp'], 'kills.0.killed_at'],
        'weapon over 100 characters' => [['weapon' => str_repeat('x', 101)], 'kills.0.weapon'],
        'unexpected field' => [['server_id' => 1], 'kills.0'],
    ]);

    it('returns 422 when the attacker is also the victim, even with a dashed UUID', function () {
        $player = MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/kills', minecraftPlayerKillEnvelope($player, $player, [
                'victim_uuid' => '069a79f4-44e9-4726-a5be-fca90e38aaf5',
            ]))
            ->assertInvalid(['kills.0.victim_uuid' => 'The victim must be different from the attacker.']);

        $this->assertDatabaseCount(MinecraftPlayerKill::class, 0);
    });

    it('returns 422 for an unknown player and rolls back the receipt so the event can be retried', function () {
        $attacker = MinecraftPlayer::factory()->create();
        $victim = MinecraftPlayer::factory()->make(['uuid' => '069a79f444e94726a5befca90e38aaf5']);
        $serverToken = ServerToken::factory()->create();

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/kills', minecraftPlayerKillEnvelope($attacker, $victim))
            ->assertInvalid(['kills' => 'One or more player UUIDs do not exist.']);

        $this->assertDatabaseCount(MinecraftPlayerKill::class, 0);
        $this->assertDatabaseCount('event_receipts', 0);

        $victim->save();
        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/kills', minecraftPlayerKillEnvelope($attacker, $victim))
            ->assertNoContent();

        $this->assertDatabaseHas(MinecraftPlayerKill::class, ['victim_player_id' => $victim->id]);
    });
});

describe('recording', function () {
    it('stores a kill in UTC with its weapon and records the receipt', function () {
        $attacker = MinecraftPlayer::factory()->create();
        $victim = MinecraftPlayer::factory()->create();
        $serverToken = ServerToken::factory()->create();

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/kills', minecraftPlayerKillEnvelope($attacker, $victim, [
                'killed_at' => '2026-12-02T18:30:00+02:00',
            ]))
            ->assertNoContent();

        $this->assertDatabaseHas(MinecraftPlayerKill::class, [
            'event_id' => '3f0c1c55-7d0f-4c3e-9a0b-2f6c1f7a9e21',
            'player_id' => $attacker->id,
            'victim_player_id' => $victim->id,
            'weapon' => 'minecraft:diamond_sword',
            'killed_at' => '2026-12-02 16:30:00',
        ]);
        $this->assertDatabaseHas('event_receipts', [
            'server_id' => $serverToken->server_id,
            'event_type' => 'minecraft.player_kill',
            'event_id' => '3f0c1c55-7d0f-4c3e-9a0b-2f6c1f7a9e21',
            'response_status' => 200,
        ]);
    });

    it('stores a kill without a weapon', function () {
        $attacker = MinecraftPlayer::factory()->create();
        $victim = MinecraftPlayer::factory()->create();
        $envelope = minecraftPlayerKillEnvelope($attacker, $victim);
        unset($envelope['payload']['weapon']);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/kills', $envelope)
            ->assertNoContent();

        $this->assertDatabaseHas(MinecraftPlayerKill::class, ['player_id' => $attacker->id, 'weapon' => null]);
    });
});

describe('idempotency', function () {
    it('does not record another kill when the same event is retried', function () {
        $attacker = MinecraftPlayer::factory()->create();
        $victim = MinecraftPlayer::factory()->create();
        $serverToken = ServerToken::factory()->create();
        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/kills', minecraftPlayerKillEnvelope($attacker, $victim))
            ->assertNoContent()
            ->assertHeaderMissing('X-Server-Event-Replayed');

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/kills', minecraftPlayerKillEnvelope($attacker, $victim))
            ->assertNoContent()
            ->assertHeader('X-Server-Event-Replayed', 'true');

        $this->assertDatabaseCount(MinecraftPlayerKill::class, 1);
        $this->assertDatabaseCount('event_receipts', 1);
    });

    it('replays a retried event after a referenced player UUID changes', function () {
        $attacker = MinecraftPlayer::factory()->create();
        $victim = MinecraftPlayer::factory()->create();
        $serverToken = ServerToken::factory()->create();
        $envelope = minecraftPlayerKillEnvelope($attacker, $victim);
        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/kills', $envelope)
            ->assertNoContent();
        $victim->update(['uuid' => '069a79f444e94726a5befca90e38aaf5']);

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/kills', $envelope)
            ->assertNoContent();

        $this->assertDatabaseCount(MinecraftPlayerKill::class, 1);
    });

    it('returns 409 for a retried event ID with a different payload and keeps the original kill', function () {
        $attacker = MinecraftPlayer::factory()->create();
        $victim = MinecraftPlayer::factory()->create();
        $serverToken = ServerToken::factory()->create();
        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/kills', minecraftPlayerKillEnvelope($attacker, $victim))
            ->assertNoContent();

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/kills', minecraftPlayerKillEnvelope($attacker, $victim, ['weapon' => 'minecraft:bow']))
            ->assertConflict();

        $this->assertDatabaseCount(MinecraftPlayerKill::class, 1);
        $this->assertDatabaseHas(MinecraftPlayerKill::class, ['weapon' => 'minecraft:diamond_sword']);
    });

    it('returns 503 while the original result is not stored', function () {
        $attacker = MinecraftPlayer::factory()->create();
        $victim = MinecraftPlayer::factory()->create();
        $serverToken = ServerToken::factory()->create();
        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/kills', minecraftPlayerKillEnvelope($attacker, $victim))
            ->assertNoContent();
        DB::table('event_receipts')->update(['response_body' => null, 'response_status' => null]);

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/kills', minecraftPlayerKillEnvelope($attacker, $victim))
            ->assertServiceUnavailable();

        $this->assertDatabaseCount(MinecraftPlayerKill::class, 1);
    });

    it('records one kill when another server sends the same event ID', function () {
        $attacker = MinecraftPlayer::factory()->create();
        $victim = MinecraftPlayer::factory()->create();
        $firstServerToken = ServerToken::factory()->create();
        $secondServerToken = ServerToken::factory()->create();
        $this->withServerToken($firstServerToken)
            ->postJson('http://api.localhost/v3/server/ingest/kills', minecraftPlayerKillEnvelope($attacker, $victim))
            ->assertNoContent();

        $this->withServerToken($secondServerToken)
            ->postJson('http://api.localhost/v3/server/ingest/kills', minecraftPlayerKillEnvelope($attacker, $victim))
            ->assertNoContent();

        $this->assertDatabaseCount(MinecraftPlayerKill::class, 1);
        $this->assertDatabaseHas('event_receipts', ['server_id' => $firstServerToken->server_id]);
        $this->assertDatabaseHas('event_receipts', ['server_id' => $secondServerToken->server_id]);
    });
});
