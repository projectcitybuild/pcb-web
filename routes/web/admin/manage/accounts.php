<?php

use App\Http\Controllers\Admin\Manage\Accounts\AccountActivateController;
use App\Http\Controllers\Admin\Manage\Accounts\AccountApproveEmailChangeController;
use App\Http\Controllers\Admin\Manage\Accounts\AccountBadgeController;
use App\Http\Controllers\Admin\Manage\Accounts\AccountBanAppealController;
use App\Http\Controllers\Admin\Manage\Accounts\AccountBuilderRankApplicationsController;
use App\Http\Controllers\Admin\Manage\Accounts\AccountController;
use App\Http\Controllers\Admin\Manage\Accounts\AccountDeletionController;
use App\Http\Controllers\Admin\Manage\Accounts\AccountDiscordController;
use App\Http\Controllers\Admin\Manage\Accounts\AccountGameAccountController;
use App\Http\Controllers\Admin\Manage\Accounts\AccountMfaController;
use App\Http\Controllers\Admin\Manage\Accounts\AccountPlayerController;
use App\Http\Controllers\Admin\Manage\Accounts\AccountResendActivationController;
use App\Http\Controllers\Admin\Manage\Accounts\AccountRoleController;
use App\Http\Routes\RoutesWebAdmin;
use Illuminate\Support\Facades\Route;

Route::middleware('deleted-account.read-only')->group(function () {
    Route::get('accounts', [AccountController::class, 'index'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX);
    Route::get('accounts/create', [AccountController::class, 'create'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_CREATE);
    Route::post('accounts', [AccountController::class, 'store'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_STORE);
    Route::get('accounts/{account}', [AccountController::class, 'show'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW);
    Route::get('accounts/{account}/edit', [AccountController::class, 'edit'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_EDIT);
    Route::match(['PUT', 'PATCH'], 'accounts/{account}', [AccountController::class, 'update'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_UPDATE);
    Route::delete('accounts/{account}', [AccountController::class, 'destroy'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_DESTROY);
    Route::post('accounts/{account}/discord/sync', [AccountDiscordController::class, 'sync'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_DISCORD_SYNC);
    Route::delete('accounts/{account}/discord', [AccountDiscordController::class, 'destroy'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_DISCORD_DESTROY);
    Route::post('accounts/{account}/activate', [AccountActivateController::class, 'update'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_ACTIVATE_UPDATE);
    Route::delete('accounts/{account}/activate', [AccountActivateController::class, 'destroy'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_ACTIVATE_DESTROY);
    Route::post('accounts/{account}/activate/send', AccountResendActivationController::class)
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_ACTIVATE_SEND);
    Route::delete('accounts/{account}/mfa', [AccountMfaController::class, 'destroy'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_MFA_DESTROY);
    Route::post('accounts/{account}/email-change/{accountEmailChange}/approve', AccountApproveEmailChangeController::class)
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_EMAIL_CHANGE_APPROVE);
    Route::delete('accounts/{account}/player/{minecraftPlayer}', [AccountGameAccountController::class, 'delete'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYER_DESTROY);
    Route::get('accounts/{account}/roles', [AccountRoleController::class, 'index'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_ROLES_INDEX);
    Route::put('accounts/{account}/roles', [AccountRoleController::class, 'update'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_ROLES_UPDATE);
    Route::get('accounts/{account}/badges', [AccountBadgeController::class, 'index'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_BADGES_INDEX);
    Route::put('accounts/{account}/badges', [AccountBadgeController::class, 'update'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_BADGES_UPDATE);
    Route::get('accounts/{account}/players', [AccountPlayerController::class, 'create'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_CREATE);
    Route::post('accounts/{account}/players', [AccountPlayerController::class, 'store'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_STORE);
    Route::delete('accounts/{account}/players/{player}', [AccountPlayerController::class, 'destroy'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_PLAYERS_DESTROY);
    Route::get('accounts/{account}/ban-appeals', [AccountBanAppealController::class, 'index'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_BAN_APPEALS_INDEX);
    Route::get('accounts/{account}/builder-ranks', [AccountBuilderRankApplicationsController::class, 'index'])
        ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_BUILDER_RANKS_INDEX);
});

Route::delete('accounts/{account}/deletion', [AccountDeletionController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_DELETION_CANCEL);
Route::get('accounts/{account}/deletion-archive', [AccountDeletionController::class, 'show'])
    ->name(RoutesWebAdmin::MANAGE_ACCOUNTS_DELETION_ARCHIVE);
