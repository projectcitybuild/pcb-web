<?php

namespace App\Domains\Entitlements\Services;

use App\Domains\Entitlements\Data\ActivePerk;
use App\Domains\Entitlements\Data\Entitlements;
use App\Domains\Entitlements\Data\GrantedRole;
use App\Domains\Entitlements\Data\HomeAllowance;
use App\Domains\Entitlements\Data\OwnedCosmetic;
use App\Domains\Entitlements\Data\PermissionGroup;
use App\Domains\Entitlements\Data\PermissionNode;
use App\Domains\Entitlements\Sources\DonationTierRoles;
use App\Domains\Entitlements\Sources\PerkGrants;
use App\Domains\Perks\PerkPermissionAllowlist;
use App\Models\Account;
use App\Models\Role;
use Carbon\CarbonInterface;

/**
 * Calculates what an account is entitled to in-game, from every source that can grant something.
 */
final class EntitlementService
{
    public function __construct(
        private readonly DonationTierRoles $donationTierRoles,
        private readonly PerkGrants $perkGrants,
    ) {}

    public function for(Account $account): Entitlements
    {
        $grantedRoles = [
            ...array_map(fn (Role $role): GrantedRole => new GrantedRole($role), $this->assignedRoles($account)),
            ...$this->donationTierRoles->for($account),
        ];
        $roles = collect($grantedRoles)
            ->map(fn (GrantedRole $it): Role => $it->role)
            ->unique(Role::primaryKey())
            ->values()
            ->all();
        $perks = $this->perkGrants->for($account);

        return new Entitlements(
            roles: $roles,
            permissionGroups: $this->permissionGroups($grantedRoles),
            permissionNodes: $this->permissionNodes($perks),
            cosmetics: $this->cosmetics($perks),
            homes: HomeAllowance::from($roles, $perks),
        );
    }

    /**
     * The account's own roles, preceded by the default role if it has none besides donor roles. Donating must not
     * cost a member what the default role gives them.
     *
     * @return list<Role>
     */
    private function assignedRoles(Account $account): array
    {
        $roles = $account->roles->all();

        if ($account->roles->contains(fn (Role $role): bool => ! $role->isDonorType())) {
            return $roles;
        }

        return [...Role::whereDefault()->limit(1)->get()->all(), ...$roles];
    }

    /**
     * Lists each LuckPerms group once. Roles without a group are left out.
     *
     * @param  list<GrantedRole>  $grantedRoles
     * @return list<PermissionGroup>
     */
    private function permissionGroups(array $grantedRoles): array
    {
        $expiriesByName = [];
        foreach ($grantedRoles as $grantedRole) {
            $name = $grantedRole->role->minecraft_name;
            if (filled($name)) {
                $expiriesByName[$name][] = $grantedRole->expiresAt;
            }
        }

        return collect($expiriesByName)
            ->map(fn (array $expiries, string $name): PermissionGroup => new PermissionGroup($name, $this->lastExpiry($expiries)))
            ->values()
            ->all();
    }

    /**
     * Lists each permission node once.
     *
     * @param  list<ActivePerk>  $perks
     * @return list<PermissionNode>
     */
    private function permissionNodes(array $perks): array
    {
        $expiriesByNode = [];
        foreach ($perks as $activePerk) {
            foreach ($activePerk->perk->permissions as $permission) {
                // Checked again here, so that a node removed from the allowlist stops being granted
                if (PerkPermissionAllowlist::allows($permission->node)) {
                    $expiriesByNode[$permission->node][] = $activePerk->endsAt;
                }
            }
        }

        return collect($expiriesByNode)
            ->map(fn (array $expiries, string $node): PermissionNode => new PermissionNode($node, $this->lastExpiry($expiries)))
            ->values()
            ->all();
    }

    /**
     * Lists each cosmetic once.
     *
     * @param  list<ActivePerk>  $perks
     * @return list<OwnedCosmetic>
     */
    private function cosmetics(array $perks): array
    {
        $expiriesById = [];
        foreach ($perks as $activePerk) {
            foreach ($activePerk->perk->cosmetics as $cosmetic) {
                $expiriesById[$cosmetic->key][] = $activePerk->endsAt;
            }
        }

        return collect($expiriesById)
            ->map(fn (array $expiries, string $id): OwnedCosmetic => new OwnedCosmetic($id, $this->lastExpiry($expiries)))
            ->values()
            ->all();
    }

    /**
     * Something granted several times lasts as long as the longest grant, or forever if any grant is permanent.
     *
     * @param  non-empty-list<CarbonInterface|null>  $expiries
     */
    private function lastExpiry(array $expiries): ?CarbonInterface
    {
        return in_array(null, $expiries, strict: true) ? null : max($expiries);
    }
}
