<?php

namespace App\Http\Controllers\Admin\Manage\Players;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\WebController;
use App\Http\Data\Api\v3\Players\Homes\MinecraftHomeData;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;

class MinecraftPlayerHomeController extends WebController
{
    use AuthorizesPermissions;

    public function index(MinecraftPlayer $player)
    {
        $this->requires(WebManagePermission::HOMES_VIEW);

        return $player->homes()
            ->with('world')
            ->paginate(50)
            ->through(fn (MinecraftHome $home): MinecraftHomeData => MinecraftHomeData::fromModel($home));
    }
}
