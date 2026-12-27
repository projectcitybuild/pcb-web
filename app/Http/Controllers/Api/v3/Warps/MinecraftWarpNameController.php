<?php

namespace App\Http\Controllers\Api\v3\Warps;

use App\Http\Controllers\ApiController;
use App\Http\Data\Api\v3\Warps\MinecraftWarpNameData;
use App\Models\MinecraftWarp;
use Illuminate\Http\Request;

final class MinecraftWarpNameController extends ApiController
{
    /**
     * @response list<MinecraftWarpNameData>
     */
    public function index(Request $request): array
    {
        return MinecraftWarpNameData::collect(MinecraftWarp::get(['id', 'name']))->toArray();
    }
}
