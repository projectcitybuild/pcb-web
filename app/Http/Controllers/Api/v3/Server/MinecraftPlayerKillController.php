<?php

namespace App\Http\Controllers\Api\v3\Server;

use App\Core\Domains\Idempotency\EventIdempotency;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Domains\MinecraftServerEvents\Services\ServerEventIdempotency;
use App\Domains\MinecraftServerEvents\UseCases\RecordPlayerKill;
use App\Http\Middleware\RequireServerToken;
use Dedoc\Scramble\Attributes\BodyParameter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MinecraftPlayerKillController
{
    #[BodyParameter('payload.attacker_uuid', required: true, type: 'string', format: 'uuid')]
    #[BodyParameter('payload.victim_uuid', required: true, type: 'string', format: 'uuid')]
    #[BodyParameter('payload.weapon', type: 'string|null')]
    #[BodyParameter('payload.killed_at', required: true, type: 'string', format: 'date-time')]
    public function store(Request $request, ServerEventIdempotency $idempotency, RecordPlayerKill $recordPlayerKill): Response
    {
        $envelope = $request->validate([
            'event_id' => ['required', 'uuid'],
            'event_type' => ['required', 'string', 'in:minecraft.player_kill'],
            'payload' => ['required', 'array'],
        ]);
        $payload = $envelope['payload'];
        $payload['event_id'] = $envelope['event_id'];
        $input = ['kills' => [$payload]];

        $validated = validator($input, [
            'kills' => ['required', 'array', 'min:1', 'max:100'],
            'kills.*' => ['required', 'array:event_id,attacker_uuid,victim_uuid,weapon,killed_at'],
            'kills.*.event_id' => ['required', 'uuid', 'distinct'],
            'kills.*.attacker_uuid' => ['required', new MinecraftUUIDRule],
            'kills.*.victim_uuid' => ['required', new MinecraftUUIDRule],
            'kills.*.weapon' => ['sometimes', 'nullable', 'string', 'max:100'],
            'kills.*.killed_at' => ['required', 'date'],
        ])->validate();

        foreach ($validated['kills'] as $index => $kill) {
            if ((new MinecraftUUID($kill['attacker_uuid']))->trimmed() ===
                (new MinecraftUUID($kill['victim_uuid']))->trimmed()) {
                throw ValidationException::withMessages([
                    "kills.$index.victim_uuid" => ['The victim must be different from the attacker.'],
                ]);
            }
        }

        $serverId = (int) $request->attributes->get(RequireServerToken::SERVER_ID_ATTRIBUTE);
        $replayed = false;
        DB::transaction(function () use ($validated, $idempotency, $recordPlayerKill, $serverId, &$replayed) {
            foreach ($validated['kills'] as $kill) {
                $attackerUuid = (new MinecraftUUID($kill['attacker_uuid']))->trimmed();
                $victimUuid = (new MinecraftUUID($kill['victim_uuid']))->trimmed();
                $payload = $kill;
                unset($payload['event_id']);

                $response = $idempotency->execute(
                    scope: $serverId,
                    eventType: 'minecraft.player_kill',
                    eventId: $kill['event_id'],
                    payload: $payload,
                    operation: function () use ($recordPlayerKill, $kill, $attackerUuid, $victimUuid): array {
                        $record = $recordPlayerKill->execute(
                            eventId: $kill['event_id'],
                            attackerUuid: $attackerUuid,
                            victimUuid: $victimUuid,
                            weapon: $kill['weapon'] ?? null,
                            killedAt: $kill['killed_at'],
                        );

                        if ($record === null) {
                            throw ValidationException::withMessages([
                                'kills' => ['One or more player UUIDs do not exist.'],
                            ]);
                        }

                        return ['id' => $record->id];
                    },
                );
                $replayed = $replayed || $response->headers->has('X-Server-Event-Replayed');
            }
        }, attempts: EventIdempotency::TRANSACTION_ATTEMPTS);

        // The body stays empty, so the header is the only way a server can tell a retry was already recorded.
        return $replayed
            ? response()->noContent()->header('X-Server-Event-Replayed', 'true')
            : response()->noContent();
    }
}
