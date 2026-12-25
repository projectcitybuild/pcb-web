<?php

namespace App\Domains\MinecraftHomes\Services;

use App\Core\Domains\MinecraftCoordinate\MinecraftCoordinate;
use App\Domains\Entitlements\Data\HomeAllowance;
use App\Domains\Entitlements\Services\EntitlementService;
use App\Domains\MinecraftHomes\Data\HomeCount;
use App\Domains\MinecraftHomes\Exceptions\HomeAlreadyExistsException;
use App\Domains\MinecraftHomes\Exceptions\HomeLimitReachedException;
use App\Domains\MinecraftWorlds\Services\MinecraftWorldResolver;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;
use Illuminate\Auth\Access\AuthorizationException;

class HomeService
{
    use AuthorizesPermissions;

    public function __construct(
        private readonly EntitlementService $entitlementService,
        private readonly MinecraftWorldResolver $worlds,
    ) {}

    public function count(MinecraftPlayer $player): ?HomeCount
    {
        $account = $player->account;
        $homes = $account === null
            ? new HomeAllowance(sources: [])
            : $this->entitlementService->for($account)->homes;

        return new HomeCount(
            used: MinecraftHome::where('player_id', $player->id)->count(),
            allowed: max(1, $homes->total()), // Always grant at least 1 home
            sources: $homes->sources,
        );
    }

    public function create(
        MinecraftPlayer $player,
        MinecraftCoordinate $coordinate,
        string $name,
    ): MinecraftHome {
        $exists = MinecraftHome::where('name', $name)
            ->where('player_id', $player->id)
            ->exists();

        if ($exists) {
            throw new HomeAlreadyExistsException;
        }

        $count = $this->count($player);
        if ($count->atLimit()) {
            throw new HomeLimitReachedException('You cannot create more than '.$count->allowed.' homes');
        }

        return MinecraftHome::create([
            'name' => $name,
            'player_id' => $player->id,
            ...$this->worlds->withWorldId($coordinate->toArray()),
        ]);
    }

    public function update(
        MinecraftHome $home,
        MinecraftPlayer $player,
        MinecraftCoordinate $coordinate,
        string $name,
    ): MinecraftHome {
        $this->assertCanAccess($home, $player);

        $exists = MinecraftHome::where('name', $name)
            ->where('player_id', $player->id)
            ->where('id', '!=', $home->id)
            ->exists();

        if ($exists) {
            throw new HomeAlreadyExistsException;
        }

        $home->update([
            'name' => $name,
            'player_id' => $player->id,
            ...$this->worlds->withWorldId($coordinate->toArray()),
        ]);

        return $home;
    }

    public function delete(
        MinecraftHome $home,
        MinecraftPlayer $player,
    ) {
        $this->assertCanAccess($home, $player);

        $home->delete();
    }

    public function show(
        MinecraftHome $home,
        MinecraftPlayer $player,
    ): MinecraftHome {
        $this->assertCanAccess($home, $player);
        return $home;
    }

    private function assertCanAccess(MinecraftHome $home, MinecraftPlayer $player): void
    {
        $isOwner = $home->player_id === $player->id;
        if ($isOwner) {
            return;
        }

        $canEdit = $this->can(WebManagePermission::HOMES_EDIT);
        throw_if(! $canEdit, AuthorizationException::class);
    }
}
