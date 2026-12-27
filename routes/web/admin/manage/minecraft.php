<?php

use App\Http\Controllers\Admin\Manage\Minecraft\MinecraftConfigController;
use App\Http\Controllers\Admin\Manage\Minecraft\MinecraftWarpController;
use App\Http\Controllers\Admin\Manage\Minecraft\MinecraftWorldController;
use App\Http\Controllers\Admin\Manage\Servers\ServerController;
use App\Http\Controllers\Admin\Manage\Servers\ServerTokenController;
use App\Http\Routes\RoutesWebAdmin;
use Illuminate\Support\Facades\Route;

Route::get('minecraft/config', [MinecraftConfigController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_MINECRAFT_CONFIG_CREATE);
Route::post('minecraft/config', [MinecraftConfigController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_MINECRAFT_CONFIG_STORE);
Route::get('minecraft/warps', [MinecraftWarpController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_INDEX);
Route::get('minecraft/warps/create', [MinecraftWarpController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_CREATE);
Route::post('minecraft/warps', [MinecraftWarpController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_STORE);
Route::get('minecraft/warps/{warp}/edit', [MinecraftWarpController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_EDIT);
Route::match(['PUT', 'PATCH'], 'minecraft/warps/{warp}', [MinecraftWarpController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_UPDATE);
Route::delete('minecraft/warps/{warp}', [MinecraftWarpController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_DESTROY);
Route::get('minecraft/worlds', [MinecraftWorldController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_INDEX);
Route::get('minecraft/worlds/create', [MinecraftWorldController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_CREATE);
Route::post('minecraft/worlds', [MinecraftWorldController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_STORE);
Route::get('minecraft/worlds/{world}/edit', [MinecraftWorldController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_EDIT);
Route::match(['PUT', 'PATCH'], 'minecraft/worlds/{world}', [MinecraftWorldController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_UPDATE);
Route::delete('minecraft/worlds/{world}', [MinecraftWorldController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_DESTROY);

Route::get('servers', [ServerController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_SERVERS_INDEX);
Route::get('servers/create', [ServerController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_SERVERS_CREATE);
Route::post('servers', [ServerController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_SERVERS_STORE);
Route::get('servers/{server}/edit', [ServerController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_SERVERS_EDIT);
Route::match(['PUT', 'PATCH'], 'servers/{server}', [ServerController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_SERVERS_UPDATE);
Route::delete('servers/{server}', [ServerController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_SERVERS_DESTROY);

Route::get('server-tokens', [ServerTokenController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX);
Route::get('server-tokens/create', [ServerTokenController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_SERVER_TOKENS_CREATE);
Route::post('server-tokens', [ServerTokenController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_SERVER_TOKENS_STORE);
Route::get('server-tokens/{server_token}/edit', [ServerTokenController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_SERVER_TOKENS_EDIT);
Route::match(['PUT', 'PATCH'], 'server-tokens/{server_token}', [ServerTokenController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_SERVER_TOKENS_UPDATE);
Route::delete('server-tokens/{server_token}', [ServerTokenController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_SERVER_TOKENS_DESTROY);
