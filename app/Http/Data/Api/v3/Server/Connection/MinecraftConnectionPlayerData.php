<?php

namespace App\Http\Data\Api\v3\Server\Connection;

use App\Domains\MinecraftEventBus\Data\MinecraftPlayerApiData;
use App\Http\Data\Api\v3\Server\PlayerOpElevationApiData;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;

#[SchemaName('MinecraftConnectionPlayerData')]
class MinecraftConnectionPlayerData extends Data
{
    /** @var list<MinecraftConnectionRoleData> */
    public array $roles;

    /** @var list<MinecraftConnectionBadgeData> */
    public array $badges;

    /** @var list<MinecraftConnectionTrophyData> */
    public array $trophies;

    /** @var list<MinecraftConnectionMilestoneData> */
    public array $milestones;

    /** @var list<MinecraftConnectionPermissionGroupData> */
    public array $permission_groups;

    /** @var list<MinecraftConnectionPermissionNodeData> */
    public array $permission_nodes;

    /** @var list<MinecraftConnectionCosmeticData> */
    public array $cosmetics;

    public function __construct(
        public ?AccountApiData $account,
        public MinecraftPlayerApiData $player,
        array $roles,
        array $badges,
        array $trophies,
        array $milestones,
        array $permission_groups,
        array $permission_nodes,
        array $cosmetics,
        public ?MinecraftConnectionLoadoutData $loadout,
        public ?PlayerOpElevationApiData $elevation,
        public MinecraftConnectionSocialData $social,
    ) {
        $this->roles = $roles;
        $this->badges = $badges;
        $this->trophies = $trophies;
        $this->milestones = $milestones;
        $this->permission_groups = $permission_groups;
        $this->permission_nodes = $permission_nodes;
        $this->cosmetics = $cosmetics;
    }
}
