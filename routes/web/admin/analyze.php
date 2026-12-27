<?php

use App\Http\Controllers\Admin\Analyze\CommandUsageController;
use App\Http\Controllers\Admin\Analyze\MonetizationController;
use App\Http\Controllers\Admin\Analyze\NewPlayerFunnelController;
use App\Http\Controllers\Admin\Analyze\PlacePopularityController;
use App\Http\Controllers\Admin\Analyze\PlayerRetentionController;
use App\Http\Controllers\Admin\Analyze\ServerAnalyticsController;
use App\Http\Routes\RoutesWebAdmin;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/analyze/command-usage')
    ->name(RoutesWebAdmin::ANALYZE_INDEX);

Route::get('command-usage', [CommandUsageController::class, 'index'])
    ->name(RoutesWebAdmin::ANALYZE_COMMAND_USAGE);

Route::get('monetization', [MonetizationController::class, 'index'])
    ->name(RoutesWebAdmin::ANALYZE_MONETIZATION);

Route::get('new-players', [NewPlayerFunnelController::class, 'index'])
    ->name(RoutesWebAdmin::ANALYZE_NEW_PLAYERS);

Route::get('player-retention', [PlayerRetentionController::class, 'index'])
    ->name(RoutesWebAdmin::ANALYZE_PLAYER_RETENTION);

Route::get('server', [ServerAnalyticsController::class, 'index'])
    ->name(RoutesWebAdmin::ANALYZE_SERVER);

Route::get('worlds-and-warps', [PlacePopularityController::class, 'index'])
    ->name(RoutesWebAdmin::ANALYZE_WORLDS_AND_WARPS);
