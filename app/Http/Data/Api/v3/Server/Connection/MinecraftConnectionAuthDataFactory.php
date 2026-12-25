<?php

namespace App\Http\Data\Api\v3\Server\Connection;

use App\Domains\Badges\UseCases\GetBadges;
use App\Domains\Entitlements\Services\EntitlementService;
use App\Domains\MinecraftEventBus\Data\GameIPBanApiData;
use App\Domains\MinecraftEventBus\Data\MinecraftPlayerApiData;
use App\Domains\MinecraftEventBus\Data\MinecraftPlayerBanData;
use App\Domains\MinecraftPlayers\Data\PlayerConnection;
use App\Domains\Social\Services\SocialRelationships;
use App\Http\Data\Api\v3\Server\PlayerOpElevationApiData;
use App\Models\Account;
use App\Models\AccountFriendRequest;
use App\Models\Milestone;
use App\Models\MinecraftPlayer;
use App\Models\PlayerOpElevation;

/**
 * Collects everything that a Minecraft server needs to know about a player who joins or is online.
 */
final class MinecraftConnectionAuthDataFactory
{
    public function __construct(
        private readonly EntitlementService $entitlementService,
        private readonly GetBadges $getBadges,
        private readonly SocialRelationships $socialRelationships,
    ) {}

    public function make(PlayerConnection $connection): MinecraftConnectionAuthData
    {
        return new MinecraftConnectionAuthData(
            bans: $this->getBans($connection),
            player: $connection->isBanned() ? null : $this->getPlayerData($connection->player),
        );
    }

    private function getBans(PlayerConnection $connection): ?MinecraftConnectionBansData
    {
        if (! $connection->isBanned()) {
            return null;
        }

        return new MinecraftConnectionBansData(
            uuid: $connection->playerBan === null ? null : MinecraftPlayerBanData::fromModel($connection->playerBan),
            ip: $connection->ipBan === null ? null : GameIPBanApiData::fromModel($connection->ipBan),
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
            trophies: $this->getTrophies($account),
            milestones: $this->getMilestones($account),
            permission_groups: array_map(
                MinecraftConnectionPermissionGroupData::fromEntitlement(...),
                $entitlements->permissionGroups ?? [],
            ),
            permission_nodes: array_map(
                MinecraftConnectionPermissionNodeData::fromEntitlement(...),
                $entitlements->permissionNodes ?? [],
            ),
            cosmetics: array_map(
                MinecraftConnectionCosmeticData::fromEntitlement(...),
                $entitlements->cosmetics ?? [],
            ),
            loadout: $player->loadout === null ? null : MinecraftConnectionLoadoutData::fromModel($player->loadout),
            elevation: $elevation === null ? null : PlayerOpElevationApiData::fromModel($elevation),
            social: $this->getSocialData($account),
        );
    }

    /**
     * @return list<MinecraftConnectionTrophyData> Newest first
     */
    private function getTrophies(?Account $account): array
    {
        if ($account === null) {
            return [];
        }

        return $account->trophies()
            ->with('event')
            ->orderByDesc('awarded_on')
            ->orderByDesc('id')
            ->get()
            ->map(MinecraftConnectionTrophyData::fromModel(...))
            ->all();
    }

    /**
     * @return list<MinecraftConnectionMilestoneData>
     */
    private function getMilestones(?Account $account): array
    {
        if ($account === null) {
            return [];
        }

        return Milestone::whereRelation('accountMilestones', 'account_id', $account->id)
            ->orderBy('type')
            ->orderBy('threshold')
            ->get()
            ->map(MinecraftConnectionMilestoneData::fromModel(...))
            ->all();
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
