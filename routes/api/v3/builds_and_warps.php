<?php

use App\Http\Controllers\Api\v3\Builds\MinecraftBuildController;
use App\Http\Controllers\Api\v3\Builds\MinecraftBuildNameController;
use App\Http\Controllers\Api\v3\Builds\MinecraftBuildVoteController;
use App\Http\Controllers\Api\v3\Warps\MinecraftWarpController;
use App\Http\Controllers\Api\v3\Warps\MinecraftWarpNameController;
use Illuminate\Support\Facades\Route;

Route::prefix('builds')->group(function () {
    Route::get('/', [MinecraftBuildController::class, 'index']);
    Route::post('/', [MinecraftBuildController::class, 'store']);
    Route::get('names', [MinecraftBuildNameController::class, 'index']);

    Route::get('{build}', [MinecraftBuildController::class, 'show']);
    Route::put('{build}', [MinecraftBuildController::class, 'update']);
    Route::patch('{build}', [MinecraftBuildController::class, 'patch']);
    Route::delete('{build}', [MinecraftBuildController::class, 'destroy']);

    Route::post('{build}/vote', [MinecraftBuildVoteController::class, 'store']);
    Route::delete('{build}/vote', [MinecraftBuildVoteController::class, 'destroy']);
});

Route::prefix('warps')->group(function () {
    Route::get('/', [MinecraftWarpController::class, 'index']);
    Route::post('/', [MinecraftWarpController::class, 'store']);
    Route::get('names', [MinecraftWarpNameController::class, 'index']);
    Route::get('all', [MinecraftWarpController::class, 'bulk']);

    Route::get('{warp}', [MinecraftWarpController::class, 'show']);
    Route::put('{warp}', [MinecraftWarpController::class, 'update']);
    Route::delete('{warp}', [MinecraftWarpController::class, 'destroy']);
});
