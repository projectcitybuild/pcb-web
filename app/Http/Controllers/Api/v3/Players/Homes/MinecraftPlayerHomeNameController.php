<?php

namespace App\Http\Controllers\Api\v3\Players\Homes;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Http\Controllers\ApiController;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

final class MinecraftPlayerHomeNameController extends ApiController
{
    /**
     * @response list<array{id: int, name: string}>
     */
    public function index(Request $request, MinecraftUUID $minecraftUUID): Collection
    {
        $player = MinecraftPlayer::whereUuid($minecraftUUID)->first();
        abort_if($player === null, 404, 'Player not found');

        return MinecraftHome::where('player_id', $player->id)
            ->get(['id', 'name']);
    }
}
