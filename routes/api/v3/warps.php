<?php

use App\Http\Controllers\Api\v3\Warps\MinecraftWarpController;
use App\Http\Controllers\Api\v3\Warps\MinecraftWarpNameController;
use Illuminate\Support\Facades\Route;

Route::prefix('warps')->group(function () {
    Route::get('/', [MinecraftWarpController::class, 'index']);
    Route::post('/', [MinecraftWarpController::class, 'store']);
    Route::get('names', [MinecraftWarpNameController::class, 'index']);
    Route::get('all', [MinecraftWarpController::class, 'bulk']);

    Route::get('{warp}', [MinecraftWarpController::class, 'show']);
    Route::put('{warp}', [MinecraftWarpController::class, 'update']);
    Route::delete('{warp}', [MinecraftWarpController::class, 'destroy']);
});
