<?php

use App\Http\Controllers\Api\v3\Server\MinecraftConfigController;
use App\Http\Controllers\Api\v3\Server\MinecraftConnectionAuthController;
use App\Http\Controllers\Api\v3\Server\MinecraftConnectionEndController;
use App\Http\Controllers\Api\v3\Server\MinecraftConnectionStartController;
use App\Http\Controllers\Api\v3\Server\MinecraftCosmeticController;
use App\Http\Controllers\Api\v3\Server\MinecraftOnlinePlayersController;
use App\Http\Controllers\Api\v3\Server\MinecraftPlayerStateController;
use App\Http\Controllers\Api\v3\Server\MinecraftServerEventController;
use Illuminate\Support\Facades\Route;

Route::prefix('server')->group(function () {
    Route::get('config', MinecraftConfigController::class);
    Route::get('cosmetics', MinecraftCosmeticController::class);

    Route::post('connection/authorize', MinecraftConnectionAuthController::class);
    Route::post('connection/start', MinecraftConnectionStartController::class);
    Route::post('connection/end', MinecraftConnectionEndController::class);

    Route::post('players/online', MinecraftOnlinePlayersController::class);
    Route::post('players/state', MinecraftPlayerStateController::class);

    Route::post('events/poll', MinecraftServerEventController::class);
});
