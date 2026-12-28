<?php

use App\Http\Controllers\Api\v3\Bans\PlayerBanController;
use App\Http\Controllers\Api\v3\Server\MinecraftCommandExecutionAuditController;
use App\Http\Controllers\Api\v3\Server\MinecraftConfigController;
use App\Http\Controllers\Api\v3\Server\MinecraftConnectionAuthController;
use App\Http\Controllers\Api\v3\Server\MinecraftConnectionEndController;
use App\Http\Controllers\Api\v3\Server\MinecraftConnectionStartController;
use App\Http\Controllers\Api\v3\Server\MinecraftCosmeticController;
use App\Http\Controllers\Api\v3\Server\MinecraftItemContentAuditController;
use App\Http\Controllers\Api\v3\Server\MinecraftOnlinePlayersController;
use App\Http\Controllers\Api\v3\Server\MinecraftOpAuditController;
use App\Http\Controllers\Api\v3\Server\MinecraftPlayerKillController;
use App\Http\Controllers\Api\v3\Server\MinecraftPlayerNicknameChangeController;
use App\Http\Controllers\Api\v3\Server\MinecraftPlayerStateController;
use App\Http\Controllers\Api\v3\Server\MinecraftPlayerTeleportIngestController;
use App\Http\Controllers\Api\v3\Server\MinecraftPlayerWorldTimeController;
use App\Http\Controllers\Api\v3\Server\MinecraftRegisterController;
use App\Http\Controllers\Api\v3\Server\MinecraftSecurityAlertController;
use App\Http\Controllers\Api\v3\Server\MinecraftServerEventController;
use App\Http\Controllers\Api\v3\Server\MinecraftStatsController;
use App\Http\Controllers\Api\v3\Server\MinecraftVoteController;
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

    // What happened on the server. PCBridge sends most of these again until they succeed.
    Route::prefix('ingest')->group(function () {
        Route::post('nickname-changes', [MinecraftPlayerNicknameChangeController::class, 'store']);
        Route::post('op-commands', [MinecraftOpAuditController::class, 'store']);
        Route::post('teleports', [MinecraftPlayerTeleportIngestController::class, 'store']);

        // Only events that the server sends again until they succeed, because these fail early on a locked row
        Route::middleware('limit-lock-wait')->group(function () {
            Route::post('bans', [PlayerBanController::class, 'store']);
            Route::post('command-executions', [MinecraftCommandExecutionAuditController::class, 'store']);
            Route::post('item-content', [MinecraftItemContentAuditController::class, 'store']);
            Route::post('kills', [MinecraftPlayerKillController::class, 'store']);
            Route::post('player-stats', [MinecraftStatsController::class, 'store']);
            Route::post('security-alerts', [MinecraftSecurityAlertController::class, 'store']);
            Route::post('votes', [MinecraftVoteController::class, 'store']);
            Route::post('world-times', [MinecraftPlayerWorldTimeController::class, 'store']);
        });
    });
});

Route::prefix('registrations')->group(function () {
    Route::post('/', [MinecraftRegisterController::class, 'store'])
        ->middleware('throttle:3,1');
    Route::post('verify', [MinecraftRegisterController::class, 'verify'])
        ->middleware('throttle:12,1');
});

Route::prefix('bans/uuid')->group(function () {
    Route::put('{banId}', [PlayerBanController::class, 'update']);
    Route::delete('{banId}', [PlayerBanController::class, 'delete']);
});
