<?php

use App\Http\Controllers\Api\v3\Builds\MinecraftBuildController;
use App\Http\Controllers\Api\v3\Builds\MinecraftBuildNameController;
use App\Http\Controllers\Api\v3\Builds\MinecraftBuildVoteController;
use Illuminate\Support\Facades\Route;

Route::prefix('builds')->group(function () {
    Route::get('/', [MinecraftBuildController::class, 'index']);
    Route::post('/', [MinecraftBuildController::class, 'store']);
    Route::get('names', [MinecraftBuildNameController::class, 'index']);

    Route::get('{build}', [MinecraftBuildController::class, 'show']);
    Route::put('{build}', [MinecraftBuildController::class, 'update']);
    Route::delete('{build}', [MinecraftBuildController::class, 'destroy']);
    Route::patch('{build}/set', [MinecraftBuildController::class, 'patch']);

    Route::post('{build}/vote', [MinecraftBuildVoteController::class, 'store']);
    Route::delete('{build}/vote', [MinecraftBuildVoteController::class, 'destroy']);
});
