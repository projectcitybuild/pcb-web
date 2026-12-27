<?php

use App\Http\Controllers\Api\v3\Players\Homes\MinecraftPlayerHomeController;
use App\Http\Controllers\Api\v3\Players\Homes\MinecraftPlayerHomeLimitController;
use App\Http\Controllers\Api\v3\Players\Homes\MinecraftPlayerHomeNameController;
use App\Http\Controllers\Api\v3\Players\Mail\MinecraftPlayerMailController;
use App\Http\Controllers\Api\v3\Players\MinecraftOpElevationController;
use App\Http\Controllers\Api\v3\Players\MinecraftPlayerBanController;
use App\Http\Controllers\Api\v3\Players\MinecraftPlayerController;
use App\Http\Controllers\Api\v3\Players\MinecraftPlayerLoadoutController;
use App\Http\Controllers\Api\v3\Players\MinecraftPlayerTeleportController;
use App\Http\Controllers\Api\v3\Players\Social\MinecraftPlayerBlockController;
use App\Http\Controllers\Api\v3\Players\Social\MinecraftPlayerFriendController;
use App\Http\Controllers\Api\v3\Players\Social\MinecraftPlayerFriendRequestController;
use App\Http\Routes\RoutesApi;
use Illuminate\Support\Facades\Route;

Route::prefix('players/{minecraft_uuid}')->group(function () {
    Route::get('/', [MinecraftPlayerController::class, 'show']);
    Route::patch('/', [MinecraftPlayerController::class, 'update']);

    Route::get('bans', [MinecraftPlayerBanController::class, 'index']);

    Route::post('op-elevation', [MinecraftOpElevationController::class, 'store']);
    Route::delete('op-elevation', [MinecraftOpElevationController::class, 'destroy']);

    Route::put('loadout', [MinecraftPlayerLoadoutController::class, 'update']);

    Route::prefix('mail')->group(function () {
        Route::get('/', [MinecraftPlayerMailController::class, 'index'])->name(RoutesApi::PLAYERS_MAIL_INDEX);
        Route::post('/', [MinecraftPlayerMailController::class, 'store'])
            ->middleware('throttle:player-mail-send')
            ->name(RoutesApi::PLAYERS_MAIL_STORE);
        Route::get('unread-count', [MinecraftPlayerMailController::class, 'unreadCount'])
            ->name(RoutesApi::PLAYERS_MAIL_UNREAD_COUNT);
        Route::get('{mailId}', [MinecraftPlayerMailController::class, 'show'])
            ->whereNumber('mailId')
            ->name(RoutesApi::PLAYERS_MAIL_SHOW);
        Route::patch('{mailId}/read', [MinecraftPlayerMailController::class, 'markRead'])
            ->whereNumber('mailId')
            ->name(RoutesApi::PLAYERS_MAIL_READ);
        Route::patch('{mailId}/unread', [MinecraftPlayerMailController::class, 'markUnread'])
            ->whereNumber('mailId')
            ->name(RoutesApi::PLAYERS_MAIL_UNREAD);
        Route::delete('{mailId}', [MinecraftPlayerMailController::class, 'destroy'])
            ->whereNumber('mailId')
            ->name(RoutesApi::PLAYERS_MAIL_DESTROY);
    });

    Route::prefix('homes')->group(function () {
        Route::get('/', [MinecraftPlayerHomeController::class, 'index']);
        Route::post('/', [MinecraftPlayerHomeController::class, 'store']);
        Route::get('names', [MinecraftPlayerHomeNameController::class, 'index']);
        Route::get('limit', MinecraftPlayerHomeLimitController::class);

        Route::get('{home}', [MinecraftPlayerHomeController::class, 'show']);
        Route::put('{home}', [MinecraftPlayerHomeController::class, 'update']);
        Route::delete('{home}', [MinecraftPlayerHomeController::class, 'destroy']);
    });

    Route::get('teleports', [MinecraftPlayerTeleportController::class, 'index']);
    Route::get('teleports/{teleportId}', [MinecraftPlayerTeleportController::class, 'show'])
        ->whereUuid('teleportId');

    Route::get('blocks', [MinecraftPlayerBlockController::class, 'index']);
    Route::post('blocks', [MinecraftPlayerBlockController::class, 'store']);
    Route::delete('blocks/{targetUuid}', [MinecraftPlayerBlockController::class, 'destroy']);

    Route::get('friends', [MinecraftPlayerFriendController::class, 'index']);
    Route::delete('friends/{targetUuid}', [MinecraftPlayerFriendController::class, 'destroy']);

    Route::get('friend-requests', [MinecraftPlayerFriendRequestController::class, 'index']);
    Route::post('friend-requests', [MinecraftPlayerFriendRequestController::class, 'store']);
    Route::post('friend-requests/{targetUuid}/accept', [MinecraftPlayerFriendRequestController::class, 'accept']);
    Route::delete('friend-requests/{targetUuid}', [MinecraftPlayerFriendRequestController::class, 'destroy']);
});
