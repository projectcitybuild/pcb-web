<?php

namespace App\Http\Controllers\Admin\Manage\Players;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\UseCases\LookupMinecraftUUID;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\WebController;
use App\Http\Data\Api\v3\Players\MinecraftPlayerData;
use App\Models\MinecraftPlayer;
use Illuminate\Validation\ValidationException;

class MinecraftPlayerAliasRefreshController extends WebController
{
    use AuthorizesPermissions;

    public function __invoke(MinecraftPlayer $player, LookupMinecraftUUID $lookupMinecraftUUID)
    {
        $this->requires(WebManagePermission::PLAYERS_EDIT);

        $lookup = $lookupMinecraftUUID->fetch(MinecraftUUID::tryParse($player->uuid));
        if (blank($lookup?->username)) {
            throw ValidationException::withMessages(['uuid' => 'UUID not found']);
        }

        $player->update(['alias' => $lookup->username]);

        // The page replaces its player prop with this response, so it must have the same shape as the show page's.
        $player->load(['account'])->loadCount('votes');

        return response()->json(
            MinecraftPlayerData::fromModel($player, $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL))->toArray(),
        );
    }
}
