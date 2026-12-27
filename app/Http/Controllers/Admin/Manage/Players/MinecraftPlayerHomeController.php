<?php

namespace App\Http\Controllers\Admin\Manage\Players;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Homes\AdminHomeData;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;
use Illuminate\Pagination\LengthAwarePaginator;

class MinecraftPlayerHomeController extends WebController
{
    use AuthorizesPermissions;

    public function index(MinecraftPlayer $player): LengthAwarePaginator
    {
        $this->requires(WebManagePermission::HOMES_VIEW);

        return $player->homes()
            ->with('world')
            ->paginate(50)
            ->through(fn (MinecraftHome $home): AdminHomeData => AdminHomeData::fromModel($home));
    }
}
