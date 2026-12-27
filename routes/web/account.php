<?php

use App\Http\Controllers\Front\Account\AccountBillingController;
use App\Http\Controllers\Front\Account\AccountDonationController;
use App\Http\Controllers\Front\Account\AccountGameAccountController;
use App\Http\Controllers\Front\Account\AccountMailController;
use App\Http\Controllers\Front\Account\AccountProfileController;
use App\Http\Controllers\Front\Account\AccountRecordsController;
use App\Http\Controllers\Front\Account\Settings\DeleteAccountController;
use App\Http\Controllers\Front\Account\Settings\DiscordAccountController;
use App\Http\Controllers\Front\Account\Settings\MfaDisableController;
use App\Http\Controllers\Front\Account\Settings\MfaFinishController;
use App\Http\Controllers\Front\Account\Settings\MfaResetBackupController;
use App\Http\Controllers\Front\Account\Settings\MfaSetupController;
use App\Http\Controllers\Front\Account\Settings\MfaStartController;
use App\Http\Controllers\Front\Account\Settings\MfaStatusController;
use App\Http\Controllers\Front\Account\Settings\SocialSettingsController;
use App\Http\Controllers\Front\Account\Settings\UpdateEmailController;
use App\Http\Controllers\Front\Account\Settings\UpdatePasswordController;
use App\Http\Controllers\Front\Account\Settings\UpdateUsernameController;
use App\Http\Routes\RoutesWebFront;
use Illuminate\Support\Facades\Route;

/*
 * Laravel counts all `throttle` limits of a person together, unless the last argument names a separate counter. Forms
 * that check the password share one on purpose, so that using several forms does not allow more guesses.
 */

Route::prefix('account')->middleware(['auth', 'activated', 'mfa'])->group(function () {
    Route::redirect(uri: 'settings', destination: 'settings/email')
        ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS);

    Route::get('/', [AccountProfileController::class, 'show'])
        ->name(RoutesWebFront::FRONT_ACCOUNT_PROFILE);

    Route::get('donations', [AccountDonationController::class, 'index'])
        ->name(RoutesWebFront::FRONT_ACCOUNT_DONATIONS);

    Route::get('records', [AccountRecordsController::class, 'index'])
        ->name(RoutesWebFront::FRONT_ACCOUNT_RECORDS);

    Route::prefix('mail')->group(function () {
        Route::get('/', [AccountMailController::class, 'index'])
            ->name(RoutesWebFront::FRONT_ACCOUNT_MAIL);

        Route::get('create', [AccountMailController::class, 'create'])
            ->name(RoutesWebFront::FRONT_ACCOUNT_MAIL_CREATE);

        Route::get('sent', [AccountMailController::class, 'sent'])
            ->name(RoutesWebFront::FRONT_ACCOUNT_MAIL_SENT);

        Route::get('sent/{mail}', [AccountMailController::class, 'showSent'])
            ->whereNumber('mail')
            ->name(RoutesWebFront::FRONT_ACCOUNT_MAIL_SENT_SHOW);

        Route::get('recipient', [AccountMailController::class, 'findRecipient'])
            ->name(RoutesWebFront::FRONT_ACCOUNT_MAIL_RECIPIENT)
            ->middleware('throttle:60,1,mail-recipient');

        Route::post('/', [AccountMailController::class, 'store'])
            ->name(RoutesWebFront::FRONT_ACCOUNT_MAIL_STORE)
            ->middleware('throttle:5,1,mail-send');

        Route::get('{recipient}', [AccountMailController::class, 'show'])
            ->whereNumber('recipient')
            ->name(RoutesWebFront::FRONT_ACCOUNT_MAIL_SHOW);

        Route::patch('{recipient}/read', [AccountMailController::class, 'markRead'])
            ->whereNumber('recipient')
            ->name(RoutesWebFront::FRONT_ACCOUNT_MAIL_READ);

        Route::patch('{recipient}/unread', [AccountMailController::class, 'markUnread'])
            ->whereNumber('recipient')
            ->name(RoutesWebFront::FRONT_ACCOUNT_MAIL_UNREAD);

        Route::post('{recipient}/reply', [AccountMailController::class, 'reply'])
            ->whereNumber('recipient')
            ->name(RoutesWebFront::FRONT_ACCOUNT_MAIL_REPLY)
            ->middleware('throttle:5,1,mail-send');
    });

    Route::prefix('games')->group(function () {
        Route::get('/', [AccountGameAccountController::class, 'index'])
            ->name(RoutesWebFront::FRONT_ACCOUNT_GAMES);

        Route::delete('/{minecraft_player}', [AccountGameAccountController::class, 'destroy'])
            ->name(RoutesWebFront::FRONT_ACCOUNT_GAMES_DELETE);
    });

    Route::prefix('settings')->group(function () {
        Route::prefix('discord')->group(function () {
            Route::get('/', [DiscordAccountController::class, 'show'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD);

            Route::get('connect', [DiscordAccountController::class, 'connect'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_CONNECT);

            Route::get('callback', [DiscordAccountController::class, 'callback'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_CALLBACK);

            Route::delete('/', [DiscordAccountController::class, 'unlink'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_UNLINK);

            Route::post('sync', [DiscordAccountController::class, 'sync'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_SYNC);
        });

        Route::prefix('friends-and-blocks')->group(function () {
            Route::get('/', [SocialSettingsController::class, 'show'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL);

            Route::delete('friends/{target}', [SocialSettingsController::class, 'removeFriend'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_FRIEND_REMOVE);

            Route::post('requests/{target}/accept', [SocialSettingsController::class, 'acceptRequest'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_REQUEST_ACCEPT);

            Route::delete('requests/{target}/decline', [SocialSettingsController::class, 'declineRequest'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_REQUEST_DECLINE);

            Route::delete('requests/{target}/cancel', [SocialSettingsController::class, 'cancelRequest'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_REQUEST_CANCEL);

            Route::delete('blocks/{target}', [SocialSettingsController::class, 'unblock'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_UNBLOCK);
        });

        Route::prefix('username')->group(function () {
            Route::get('/', [UpdateUsernameController::class, 'show'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_USERNAME);

            Route::post('/', [UpdateUsernameController::class, 'store'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_USERNAME_STORE);
        });

        Route::prefix('password')->group(function () {
            Route::get('/', [UpdatePasswordController::class, 'show'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_PASSWORD);

            Route::post('/', [UpdatePasswordController::class, 'store'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_PASSWORD_STORE)
                ->middleware('throttle:6,1,password');
        });

        Route::prefix('email')->group(function () {
            Route::get('/', [UpdateEmailController::class, 'show'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL);

            Route::post('/', [UpdateEmailController::class, 'store'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL_VERIFY)
                ->middleware('throttle:6,1,password');

            Route::get('update', [UpdateEmailController::class, 'update'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL_UPDATE)
                ->middleware('signed');
        });

        Route::prefix('mfa')->group(function () {
            Route::get('/', [MfaStatusController::class, 'show'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA);

            Route::post('/', MfaStartController::class)
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_START)
                ->middleware('password.confirm');

            Route::get('setup', MfaSetupController::class)
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_SETUP)
                ->middleware('password.confirm');

            Route::post('finish', MfaFinishController::class)
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_FINISH)
                ->middleware(['password.confirm', 'throttle:6,1,mfa']);

            Route::get('disable', [MfaDisableController::class, 'show'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_DISABLE)
                ->middleware('password.confirm');

            Route::delete('disable', [MfaDisableController::class, 'destroy'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_DISABLE_CONFIRM)
                ->middleware('password.confirm');

            Route::get('backup', [MfaResetBackupController::class, 'show'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_RESET_BACKUP)
                ->middleware('password.confirm');

            Route::post('backup', [MfaResetBackupController::class, 'update'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_RESET_BACKUP_CONFIRM)
                ->middleware('password.confirm');
        });

        Route::prefix('delete')->group(function () {
            Route::get('/', [DeleteAccountController::class, 'show'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DELETE);

            Route::delete('/', [DeleteAccountController::class, 'destroy'])
                ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DELETE_CONFIRM)
                ->middleware('throttle:6,1,password')
                ->block();
        });

        Route::get('billing', [AccountBillingController::class, 'index'])
            ->name(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_BILLING);
    });
});
