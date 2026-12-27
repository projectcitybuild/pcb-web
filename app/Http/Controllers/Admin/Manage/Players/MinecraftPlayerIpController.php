<?php

namespace App\Http\Controllers\Admin\Manage\Players;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Players\MinecraftPlayerIpData;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerIp;
use Illuminate\Pagination\LengthAwarePaginator;

class MinecraftPlayerIpController extends WebController
{
    use AuthorizesPermissions;

    public function index(MinecraftPlayer $player): LengthAwarePaginator
    {
        $this->requires(WebManagePermission::PLAYERS_VIEW_IPS);

        return $player
            ->ips()
            ->orderBy('times_connected', 'desc')
            ->paginate(50)
            ->through(fn (MinecraftPlayerIp $ip): array => MinecraftPlayerIpData::fromModel($ip)->toArray());
    }
}
