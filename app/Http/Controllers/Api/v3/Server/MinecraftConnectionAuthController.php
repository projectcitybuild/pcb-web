<?php

namespace App\Http\Controllers\Api\v3\Server;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Domains\Badges\UseCases\GetBadges;
use App\Domains\Entitlements\Services\EntitlementService;
use App\Domains\MinecraftBans\Services\IPBanService;
use App\Domains\MinecraftBans\Services\PlayerBanService;
use App\Domains\MinecraftEventBus\Data\GameIPBanApiData;
use App\Domains\MinecraftEventBus\Data\MinecraftPlayerApiData;
use App\Domains\MinecraftEventBus\Data\MinecraftPlayerBanData;
use App\Domains\Social\Services\SocialRelationships;
use App\Http\Controllers\ApiController;
use App\Http\Data\AccountApiData;
use App\Http\Data\MinecraftConnectionAuthData;
use App\Http\Data\MinecraftConnectionBadgeData;
use App\Http\Data\MinecraftConnectionBansData;
use App\Http\Data\MinecraftConnectionPermissionGroupData;
use App\Http\Data\MinecraftConnectionPermissionNodeData;
use App\Http\Data\MinecraftConnectionPlayerData;
use App\Http\Data\MinecraftConnectionRoleData;
use App\Http\Data\MinecraftConnectionSocialData;
use App\Http\Data\PlayerOpElevationApiData;
use App\Models\Account;
use App\Models\AccountFriendRequest;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerIp;
use App\Models\PlayerOpElevation;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class MinecraftConnectionAuthController extends ApiController
{
    public function __construct(
        private readonly EntitlementService $entitlementService,
        private readonly PlayerBanService $playerBanService,
        private readonly IPBanService $ipBanService,
        private readonly GetBadges $getBadges,
        private readonly SocialRelationships $socialRelationships,
    ) {}

    #[OpenApiResponse(status: 200, type: MinecraftConnectionAuthData::class)]
    public function __invoke(Request $request): JsonResponse
    {
        $validated = collect($request->validate([
            'uuid' => ['required', new MinecraftUUIDRule],
            'alias' => 'nullable',
            'ip' => 'ip',
        ]));

        $now = now();
        $uuid = MinecraftUUID::tryParse($validated->get('uuid'));
        $player = MinecraftPlayer::firstOrCreate($uuid, alias: $validated->get('alias'));
        if ($player->wasRecentlyCreated) {
            $player->refresh(); // Loads the database defaults
        }
        $player->load(['account.roles', 'account.donationPerks.donationTier.role']);
        $player->last_connected_at = $now;

        $playerData = null;
        $bans = $this->getBans(player: $player, ip: $validated->get('ip'));
        if ($bans === null) {
            // Only update `last_seen_at` if the user has joined the server at least once.
            // This keeps the field `null` so that clients can determine whether this is a
            // first-time joiner. All users have their `last_seen_at` updated on disconnect.
            if ($player->last_seen_at !== null) {
                $player->last_seen_at = $now;
            }
            $playerData = $this->getPlayerData($player);
        }
        $player->save();

        $ip = $validated['ip'] ?? '';
        if (! empty($ip)) {
            // Insert or update (and increment times_connected)
            MinecraftPlayerIp::upsert(
                values: [
                    [
                        'player_id' => $player->id,
                        'ip' => $ip,
                        'times_connected' => 1,
                    ],
                ],
                uniqueBy: ['player_id', 'ip'],
                update: [
                    'times_connected' => DB::raw('times_connected + 1'),
                    'updated_at',
                ],
            );
        }

        return response()->json(new MinecraftConnectionAuthData(bans: $bans, player: $playerData));
    }

    private function getBans(MinecraftPlayer $player, ?string $ip): ?MinecraftConnectionBansData
    {
        $ipBan = optional($ip, fn ($ip) => $this->ipBanService->find(ip: $ip));
        $uuidBan = $this->playerBanService->firstActive($player);

        if ($ipBan === null && $uuidBan === null) {
            return null;
        }
        return new MinecraftConnectionBansData(
            uuid: $uuidBan === null ? null : MinecraftPlayerBanData::fromModel($uuidBan),
            ip: $ipBan === null ? null : GameIPBanApiData::fromModel($ipBan),
        );
    }

    private function getPlayerData(MinecraftPlayer $player): MinecraftConnectionPlayerData
    {
        $account = $player->account;
        $entitlements = $account === null ? null : $this->entitlementService->for($account);

        $elevation = PlayerOpElevation::where('player_id', $player->id)
            ->whereActive()
            ->first();

        return new MinecraftConnectionPlayerData(
            account: $account === null ? null : AccountApiData::fromModel($account),
            player: MinecraftPlayerApiData::fromModel($player),
            roles: array_map(MinecraftConnectionRoleData::fromModel(...), $entitlements->roles ?? []),
            badges: $this->getBadges->execute($player)->map(MinecraftConnectionBadgeData::fromModel(...))->all(),
            permission_groups: array_map(
                MinecraftConnectionPermissionGroupData::fromEntitlement(...),
                $entitlements->permissionGroups ?? [],
            ),
            permission_nodes: array_map(
                MinecraftConnectionPermissionNodeData::fromEntitlement(...),
                $entitlements->permissionNodes ?? [],
            ),
            elevation: $elevation === null ? null : PlayerOpElevationApiData::fromModel($elevation),
            social: $this->getSocialData($account),
        );
    }

    private function getSocialData(?Account $account): MinecraftConnectionSocialData
    {
        if ($account === null) {
            return new MinecraftConnectionSocialData(blocked_uuids: [], incoming_friend_requests: 0);
        }
        return new MinecraftConnectionSocialData(
            blocked_uuids: $this->socialRelationships->blockedPlayerUuids($account)->all(),
            incoming_friend_requests: AccountFriendRequest::pending()
                ->where('recipient_account_id', $account->id)
                ->count(),
        );
    }
}
