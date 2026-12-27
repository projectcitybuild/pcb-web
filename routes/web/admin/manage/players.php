<?php

use App\Http\Controllers\Admin\Manage\Bans\GameIPBanController;
use App\Http\Controllers\Admin\Manage\Bans\GamePlayerBanController;
use App\Http\Controllers\Admin\Manage\Homes\HomeController;
use App\Http\Controllers\Admin\Manage\PlayerMail\PlayerMailBroadcastController;
use App\Http\Controllers\Admin\Manage\Players\MinecraftPlayerAliasRefreshController;
use App\Http\Controllers\Admin\Manage\Players\MinecraftPlayerAuditController;
use App\Http\Controllers\Admin\Manage\Players\MinecraftPlayerBanController;
use App\Http\Controllers\Admin\Manage\Players\MinecraftPlayerController;
use App\Http\Controllers\Admin\Manage\Players\MinecraftPlayerHomeController;
use App\Http\Controllers\Admin\Manage\Players\MinecraftPlayerIpController;
use App\Http\Controllers\Admin\Manage\Players\MinecraftPlayerSessionController;
use App\Http\Controllers\Admin\Manage\Players\MinecraftPlayerWarningController;
use App\Http\Controllers\Admin\Manage\Warnings\PlayerWarningController;
use App\Http\Routes\RoutesWebAdmin;
use Illuminate\Support\Facades\Route;

Route::get('players', [MinecraftPlayerController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_PLAYERS_INDEX);
Route::get('players/create', [MinecraftPlayerController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_PLAYERS_CREATE);
Route::post('players', [MinecraftPlayerController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_PLAYERS_STORE);
Route::get('players/{player}', [MinecraftPlayerController::class, 'show'])
    ->name(RoutesWebAdmin::MANAGE_PLAYERS_SHOW);
Route::get('players/{player}/edit', [MinecraftPlayerController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_PLAYERS_EDIT);
Route::match(['PUT', 'PATCH'], 'players/{player}', [MinecraftPlayerController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_PLAYERS_UPDATE);
Route::patch('players/{player}/connection-flagged', [MinecraftPlayerController::class, 'updateConnectionFlag'])
    ->name(RoutesWebAdmin::MANAGE_PLAYERS_CONNECTION_FLAGGED_UPDATE);
Route::get('players/{player}/bans', [MinecraftPlayerBanController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_PLAYERS_BANS_INDEX);
Route::get('players/{player}/warnings', [MinecraftPlayerWarningController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_PLAYERS_WARNINGS_INDEX);
Route::get('players/{player}/ips', [MinecraftPlayerIpController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_PLAYERS_IPS_INDEX);
Route::get('players/{player}/homes', [MinecraftPlayerHomeController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_PLAYERS_HOMES_INDEX);
Route::get('players/{player}/sessions', [MinecraftPlayerSessionController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_PLAYERS_SESSIONS_INDEX);
Route::get('players/{player}/audits', [MinecraftPlayerAuditController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_PLAYERS_AUDITS_INDEX);
Route::post('players/{player}/alias/refresh', MinecraftPlayerAliasRefreshController::class)
    ->name(RoutesWebAdmin::MANAGE_PLAYERS_ALIAS_REFRESH);

Route::get('player-bans', [GamePlayerBanController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX);
Route::get('player-bans/create', [GamePlayerBanController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_PLAYER_BANS_CREATE);
Route::post('player-bans', [GamePlayerBanController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_PLAYER_BANS_STORE);
Route::get('player-bans/{player_ban}/edit', [GamePlayerBanController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_PLAYER_BANS_EDIT);
Route::match(['PUT', 'PATCH'], 'player-bans/{player_ban}', [GamePlayerBanController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_PLAYER_BANS_UPDATE);
Route::delete('player-bans/{player_ban}', [GamePlayerBanController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_PLAYER_BANS_DESTROY);

Route::get('ip-bans', [GameIPBanController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_IP_BANS_INDEX);
Route::get('ip-bans/create', [GameIPBanController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_IP_BANS_CREATE);
Route::post('ip-bans', [GameIPBanController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_IP_BANS_STORE);
Route::get('ip-bans/{ip_ban}/edit', [GameIPBanController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_IP_BANS_EDIT);
Route::match(['PUT', 'PATCH'], 'ip-bans/{ip_ban}', [GameIPBanController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_IP_BANS_UPDATE);
Route::delete('ip-bans/{ip_ban}', [GameIPBanController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_IP_BANS_DESTROY);

Route::get('warnings', [PlayerWarningController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_WARNINGS_INDEX);
Route::get('warnings/create', [PlayerWarningController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_WARNINGS_CREATE);
Route::post('warnings', [PlayerWarningController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_WARNINGS_STORE);
Route::get('warnings/{warning}/edit', [PlayerWarningController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_WARNINGS_EDIT);
Route::match(['PUT', 'PATCH'], 'warnings/{warning}', [PlayerWarningController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_WARNINGS_UPDATE);
Route::delete('warnings/{warning}', [PlayerWarningController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_WARNINGS_DESTROY);

Route::get('player-mail', [PlayerMailBroadcastController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_PLAYER_MAIL_INDEX);
Route::get('player-mail/create', [PlayerMailBroadcastController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_PLAYER_MAIL_CREATE);
Route::post('player-mail', [PlayerMailBroadcastController::class, 'storeFromManage'])
    ->middleware('throttle:player-mail-send')
    ->name(RoutesWebAdmin::MANAGE_PLAYER_MAIL_STORE);
Route::get('player-mail/{broadcast}', [PlayerMailBroadcastController::class, 'show'])
    ->name(RoutesWebAdmin::MANAGE_PLAYER_MAIL_SHOW);
Route::post('player-mail/broadcasts', [PlayerMailBroadcastController::class, 'store'])
    ->middleware('throttle:player-mail-send')
    ->name(RoutesWebAdmin::MANAGE_PLAYER_MAIL_BROADCASTS_STORE);

Route::get('homes', [HomeController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_HOMES_INDEX);
Route::get('homes/create', [HomeController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_HOMES_CREATE);
Route::post('homes', [HomeController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_HOMES_STORE);
Route::get('homes/{home}/edit', [HomeController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_HOMES_EDIT);
Route::put('homes/{home}', [HomeController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_HOMES_UPDATE);
Route::delete('homes/{home}', [HomeController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_HOMES_DESTROY);
