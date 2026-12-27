<?php

namespace App\Http\Controllers\Api\v3\Bans;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Domains\MinecraftBans\Data\CreatePlayerBan;
use App\Domains\MinecraftBans\Data\UnbanType;
use App\Domains\MinecraftBans\Data\UpdatePlayerBan;
use App\Domains\MinecraftBans\Services\PlayerBanService;
use App\Domains\MinecraftBans\Services\ServerBanStateService;
use App\Domains\MinecraftEventBus\Data\MinecraftPlayerBanData;
use App\Domains\MinecraftServerEvents\Services\ServerEventIdempotency;
use App\Http\Controllers\ApiController;
use App\Http\Data\Api\v3\Bans\PlayerBanEventResultData;
use App\Http\Middleware\RequireServerToken;
use Dedoc\Scramble\Attributes\BodyParameter;
use Dedoc\Scramble\Attributes\IgnoreResponse;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class PlayerBanController extends ApiController
{
    public function __construct(
        private readonly PlayerBanService $playerBanService,
        private readonly ServerEventIdempotency $serverEventIdempotency,
        private readonly ServerBanStateService $serverBanStateService,
    ) {}

    #[BodyParameter('payload.banned_uuid', required: true, type: 'string', format: 'uuid')]
    #[BodyParameter('payload.banned_alias', required: true, type: 'string')]
    #[BodyParameter('payload.banner_uuid', type: 'string|null', format: 'uuid')]
    #[BodyParameter('payload.banner_alias', type: 'string|null')]
    #[BodyParameter('payload.reason', description: 'Required for ban.create events.', type: 'string')]
    #[BodyParameter('payload.additional_info', type: 'string|null')]
    #[BodyParameter('payload.expires_at', type: 'string|null', format: 'date-time')]
    #[BodyParameter('payload.created_at', type: 'string|null', format: 'date-time')]
    #[BodyParameter('payload.unbanned_at', description: 'Required for ban.unban events.', type: 'string|null', format: 'date-time')]
    #[BodyParameter('payload.unbanner_uuid', type: 'string|null', format: 'uuid')]
    #[BodyParameter('payload.unbanner_alias', type: 'string|null')]
    #[BodyParameter('payload.unban_type', description: 'Only used by ban.create events.', type: UnbanType::class.'|null')]
    #[BodyParameter('payload.state_version', description: 'Required for ban.unban events.', type: 'non-negative-int', format: 'int64')]
    #[OpenApiResponse(status: 200, description: 'The result of a versioned event. A ban.create event without a state_version returns the ban itself.', type: PlayerBanEventResultData::class)]
    #[IgnoreResponse(202)]
    public function store(Request $request): JsonResponse
    {
        $event = $request->validate([
            'event_id' => ['required', 'uuid'],
            'event_type' => ['required', Rule::in(['ban.create', 'ban.unban'])],
            'payload' => ['required', 'array'],
        ]);
        $eventType = $event['event_type'];
        $payloadRules = $eventType === 'ban.create' ? $this->storeRules() : $this->unbanRules();
        $payload = Validator::make($event['payload'], $payloadRules)->validate();
        $versioned = array_key_exists('state_version', $payload);
        $serverId = (int) $request->attributes->get(RequireServerToken::SERVER_ID_ATTRIBUTE);

        if (! in_array($eventType, ['ban.create', 'ban.unban'], true)) {
            throw new \InvalidArgumentException("Invalid event type: $eventType.");
        }
        $isBan = $eventType === 'ban.create';

        return $this->serverEventIdempotency->execute(
            scope: $serverId,
            eventType: $eventType,
            eventId: $event['event_id'],
            payload: $event['payload'],
            operation: fn (): array => $this->serverBanStateService->apply(
                serverId: $serverId,
                bannedUuid: $payload['banned_uuid'],
                stateVersion: (int) ($payload['state_version'] ?? 0),
                isBanned: $isBan,
                eventType: $eventType,
                payload: $payload,
                versioned: $versioned,
                operation: fn (): array => $isBan
                    ? $this->storeBan($payload)
                    : $this->unbanBan($payload),
            ),
        );
    }

    /**
     * @return array<string, array<int, mixed>|string>
     */
    private function storeRules(): array
    {
        return [
            'banned_uuid' => ['required', new MinecraftUUIDRule],
            'banned_alias' => ['required', 'string'],
            'banner_uuid' => ['nullable', new MinecraftUUIDRule],
            'banner_alias' => ['nullable', 'string'],
            'reason' => 'required',
            'additional_info' => 'nullable',
            'expires_at' => ['nullable', 'date'],
            'created_at' => ['nullable', 'date'],
            'unbanned_at' => ['nullable', 'date'],
            'unbanner_uuid' => ['nullable', new MinecraftUUIDRule],
            'unbanner_alias' => ['nullable', 'string'],
            'unban_type' => ['nullable', Rule::in(UnbanType::values())],
            'state_version' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, array<int, mixed>|string>
     */
    private function unbanRules(): array
    {
        return [
            'banned_uuid' => ['required', new MinecraftUUIDRule],
            'banned_alias' => ['required', 'string'],
            'unbanned_at' => ['required', 'date'],
            'unbanner_uuid' => ['nullable', new MinecraftUUIDRule],
            'unbanner_alias' => ['nullable', 'string'],
            'state_version' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function storeBan(array $data): array
    {
        $validated = collect($data);

        return MinecraftPlayerBanData::fromModel($this->playerBanService->storeFromServerEvent(
            new CreatePlayerBan(
                bannedUuid: new MinecraftUUID($validated->get('banned_uuid')),
                bannedAlias: $validated->get('banned_alias'),
                bannerUuid: optional($validated->get('banner_uuid'), fn ($it) => new MinecraftUUID($it)),
                bannerAlias: $validated->get('banner_alias'),
                reason: $validated->get('reason'),
                additionalInfo: $validated->get('additional_info'),
                expiresAt: optional($validated->get('expires_at'), fn ($it) => Carbon::parse($it)),
                createdAt: optional($validated->get('created_at'), fn ($it) => Carbon::parse($it)) ?? now(),
                unbannedAt: optional($validated->get('unbanned_at'), fn ($it) => Carbon::parse($it)),
                unbannerUuid: optional($validated->get('unbanner_uuid'), fn ($it) => new MinecraftUUID($it)),
                unbannerAlias: $validated->get('unbanner_alias'),
                unbanType: optional($validated->get('unban_type'), fn ($it) => UnbanType::from($it)),
            ),
        ))->toArray();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function unbanBan(array $data): array
    {
        $validated = collect($data);
        $ban = $this->playerBanService->unbanByUuid(
            bannedUuid: new MinecraftUUID($validated->get('banned_uuid')),
            bannedAlias: $validated->get('banned_alias'),
            unbannerUuid: optional($validated->get('unbanner_uuid'), fn ($it) => new MinecraftUUID($it)),
            unbannerAlias: $validated->get('unbanner_alias'),
            unbannedAt: Carbon::parse($validated->get('unbanned_at')),
        );

        return $ban === null ? [] : MinecraftPlayerBanData::fromModel($ban)->toArray();
    }

    #[OpenApiResponse(status: 200, type: MinecraftPlayerBanData::class)]
    public function update(Request $request, int $banId): array
    {
        $validated = collect($request->validate([
            'banned_uuid' => ['required', new MinecraftUUIDRule],
            'banned_alias' => ['required', 'string'],
            'banner_uuid' => ['nullable', new MinecraftUUIDRule],
            'banner_alias' => ['nullable', 'string'],
            'reason' => 'required',
            'additional_info' => 'nullable',
            'expires_at' => ['nullable', 'date'],
            'created_at' => ['required', 'date'],
            'unbanned_at' => ['nullable', 'date'],
            'unbanner_uuid' => ['nullable', new MinecraftUUIDRule],
            'unbanner_alias' => ['nullable', 'string'],
            'unban_type' => ['nullable', Rule::in(UnbanType::values())],
        ]));

        return MinecraftPlayerBanData::fromModel($this->playerBanService->update(
            new UpdatePlayerBan(
                id: $banId,
                bannedUuid: new MinecraftUUID($validated->get('banned_uuid')),
                bannedAlias: $validated->get('banned_alias'),
                bannerUuid: optional($validated->get('banner_uuid'), fn ($it) => new MinecraftUUID($it)),
                bannerAlias: $validated->get('banner_alias'),
                reason: $validated->get('reason'),
                additionalInfo: $validated->get('additional_info'),
                expiresAt: optional($validated->get('expires_at'), fn ($it) => Carbon::parse($it)),
                createdAt: Carbon::parse($validated->get('created_at')),
                unbannedAt: optional($validated->get('unbanned_at'), fn ($it) => Carbon::parse($it)),
                unbannerUuid: optional($validated->get('unbanner_uuid'), fn ($it) => new MinecraftUUID($it)),
                unbannerAlias: $validated->get('unbanner_alias'),
                unbanType: optional($validated->get('unban_type'), fn ($it) => UnbanType::from($it)),
            ),
        ))->toArray();
    }

    public function delete(Request $request, int $banId): JsonResponse
    {
        $this->playerBanService->delete(id: $banId);

        return response()->json([]);
    }
}
