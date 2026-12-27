<?php

use App\Http\Controllers\Api\v3\Server\MinecraftCommandExecutionAuditController;
use App\Http\Controllers\Api\v3\Server\MinecraftConfigController;
use App\Http\Controllers\Api\v3\Server\MinecraftConnectionAuthController;
use App\Http\Controllers\Api\v3\Server\MinecraftConnectionEndController;
use App\Http\Controllers\Api\v3\Server\MinecraftConnectionStartController;
use App\Http\Controllers\Api\v3\Server\MinecraftCosmeticController;
use App\Http\Controllers\Api\v3\Server\MinecraftItemContentAuditController;
use App\Http\Controllers\Api\v3\Server\MinecraftOnlinePlayersController;
use App\Http\Controllers\Api\v3\Server\MinecraftOpAuditController;
use App\Http\Controllers\Api\v3\Server\MinecraftOpElevationController;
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
    Route::post('players/nickname-changes', [MinecraftPlayerNicknameChangeController::class, 'store']);
    Route::post('teleports', [MinecraftPlayerTeleportIngestController::class, 'store']);
    Route::post('pim/op/grant', [MinecraftOpElevationController::class, 'grant']);
    Route::post('pim/op/revoke', [MinecraftOpElevationController::class, 'revoke']);

    // Only events that the server sends again until they succeed, because these fail early on a locked row
    Route::middleware('limit-lock-wait')->group(function () {
        Route::post('stats', [MinecraftStatsController::class, 'store']);
        Route::post('stats/kills', [MinecraftPlayerKillController::class, 'store']);
        Route::post('stats/world-times', [MinecraftPlayerWorldTimeController::class, 'store']);
        Route::post('votes', [MinecraftVoteController::class, 'store']);
        Route::post('audit/command-executions', [MinecraftCommandExecutionAuditController::class, 'store']);
        Route::post('audit/item-content', [MinecraftItemContentAuditController::class, 'store']);
        Route::post('alerts', [MinecraftSecurityAlertController::class, 'store']);
    });

    Route::post('register', [MinecraftRegisterController::class, 'store'])
        ->middleware('throttle:3,1');

    Route::put('register', [MinecraftRegisterController::class, 'update'])
        ->middleware('throttle:12,1');

    Route::post('audit/command/op', [MinecraftOpAuditController::class, 'store']);
});
