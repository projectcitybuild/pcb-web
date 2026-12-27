<?php

use App\Http\Controllers\Admin\Manage\Badges\BadgeAccountsController;
use App\Http\Controllers\Admin\Manage\Badges\BadgeController;
use App\Http\Controllers\Admin\Manage\Events\EventController;
use App\Http\Controllers\Admin\Manage\Milestones\MilestoneController;
use App\Http\Controllers\Admin\Manage\Trophies\TrophyAccountSearchController;
use App\Http\Controllers\Admin\Manage\Trophies\TrophyController;
use App\Http\Routes\RoutesWebAdmin;
use Illuminate\Support\Facades\Route;

Route::get('badges/{badge}/accounts', [BadgeAccountsController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_BADGES_ACCOUNTS);
Route::get('badges', [BadgeController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_BADGES_INDEX);
Route::get('badges/create', [BadgeController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_BADGES_CREATE);
Route::post('badges', [BadgeController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_BADGES_STORE);
Route::get('badges/{badge}', [BadgeController::class, 'show'])
    ->name(RoutesWebAdmin::MANAGE_BADGES_SHOW);
Route::get('badges/{badge}/edit', [BadgeController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_BADGES_EDIT);
Route::match(['PUT', 'PATCH'], 'badges/{badge}', [BadgeController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_BADGES_UPDATE);
Route::delete('badges/{badge}', [BadgeController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_BADGES_DESTROY);

Route::get('trophies/accounts', TrophyAccountSearchController::class)
    ->name(RoutesWebAdmin::MANAGE_TROPHIES_ACCOUNTS_SEARCH);
Route::get('trophies', [TrophyController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_TROPHIES_INDEX);
Route::get('trophies/create', [TrophyController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_TROPHIES_CREATE);
Route::post('trophies', [TrophyController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_TROPHIES_STORE);
Route::get('trophies/{trophy}/edit', [TrophyController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_TROPHIES_EDIT);
Route::match(['PUT', 'PATCH'], 'trophies/{trophy}', [TrophyController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_TROPHIES_UPDATE);
Route::delete('trophies/{trophy}', [TrophyController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_TROPHIES_DESTROY);

Route::get('milestones', [MilestoneController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_MILESTONES_INDEX);
Route::get('milestones/create', [MilestoneController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_MILESTONES_CREATE);
Route::post('milestones', [MilestoneController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_MILESTONES_STORE);
Route::get('milestones/{milestone}/edit', [MilestoneController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_MILESTONES_EDIT);
Route::match(['PUT', 'PATCH'], 'milestones/{milestone}', [MilestoneController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_MILESTONES_UPDATE);
Route::delete('milestones/{milestone}', [MilestoneController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_MILESTONES_DESTROY);

Route::get('events', [EventController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_EVENTS_INDEX);
Route::get('events/create', [EventController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_EVENTS_CREATE);
Route::post('events', [EventController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_EVENTS_STORE);
Route::get('events/{event}/edit', [EventController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_EVENTS_EDIT);
Route::match(['PUT', 'PATCH'], 'events/{event}', [EventController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_EVENTS_UPDATE);
Route::delete('events/{event}', [EventController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_EVENTS_DESTROY);
