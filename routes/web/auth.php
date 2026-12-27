<?php

use App\Http\Controllers\Front\Auth\ActivateAccountController;
use App\Http\Controllers\Front\Auth\LoginController;
use App\Http\Controllers\Front\Auth\LogoutController;
use App\Http\Controllers\Front\Auth\Mfa\MfaLoginGateController;
use App\Http\Controllers\Front\Auth\Mfa\MfaRecoveryController;
use App\Http\Controllers\Front\Auth\OidcReauthenticationController;
use App\Http\Controllers\Front\Auth\PasswordResetController;
use App\Http\Controllers\Front\Auth\ReauthController;
use App\Http\Controllers\Front\Auth\RegisterController;
use App\Http\Routes\RoutesWebFront;
use Illuminate\Support\Facades\Route;

/*
 * Laravel counts all `throttle` limits of a person together, unless the last argument names a separate counter. Forms
 * that check the password share one on purpose, so that using several forms does not allow more guesses.
 */

Route::prefix('auth')->group(function () {
    Route::prefix('login')->group(function () {
        Route::get('/', [LoginController::class, 'show'])
            ->name(RoutesWebFront::FRONT_LOGIN)
            ->middleware(['guest']);

        Route::post('/', [LoginController::class, 'login'])
            ->name(RoutesWebFront::FRONT_LOGIN_SUBMIT)
            ->middleware(['guest', 'throttle:login'])
            ->block();
    });

    Route::prefix('oidc/reauth')->group(function () {
        Route::get('/', [OidcReauthenticationController::class, 'show'])
            ->name(RoutesWebFront::FRONT_OIDC_REAUTH)
            ->block();

        Route::post('/', [OidcReauthenticationController::class, 'store'])
            ->name(RoutesWebFront::FRONT_OIDC_REAUTH_SUBMIT)
            ->middleware('throttle:6,1,password')
            ->block();
    });

    Route::get('logout', LogoutController::class)
        ->name(RoutesWebFront::FRONT_LOGOUT)
        ->middleware(['auth'])
        ->block();

    Route::prefix('confirm')->group(function () {
        Route::get('/', [ReauthController::class, 'show'])
            ->name(RoutesWebFront::FRONT_PASSWORD_CONFIRM)
            ->middleware(['auth']);

        Route::post('/', [ReauthController::class, 'store'])
            ->name(RoutesWebFront::FRONT_PASSWORD_CONFIRM_SUBMIT)
            ->middleware(['auth', 'throttle:6,1,password']);
    });

    Route::prefix('mfa')->group(function () {
        Route::get('/', [MfaLoginGateController::class, 'show'])
            ->name(RoutesWebFront::FRONT_LOGIN_MFA)
            ->middleware(['auth', 'activated', 'active-mfa']);

        Route::post('/', [MfaLoginGateController::class, 'store'])
            ->name(RoutesWebFront::FRONT_LOGIN_MFA_SUBMIT)
            ->middleware(['auth', 'activated', 'active-mfa', 'throttle:6,1,mfa'])
            ->block();

        Route::get('recover', [MfaRecoveryController::class, 'show'])
            ->name(RoutesWebFront::FRONT_LOGIN_MFA_RECOVER)
            ->middleware(['auth', 'activated', 'active-mfa']);

        Route::delete('recover', [MfaRecoveryController::class, 'destroy'])
            ->name(RoutesWebFront::FRONT_LOGIN_MFA_RECOVER_SUBMIT)
            ->middleware(['auth', 'activated', 'active-mfa', 'throttle:6,1,mfa']);
    });

    Route::prefix('password-reset')->group(function () {
        Route::get('/', [PasswordResetController::class, 'create'])
            ->name(RoutesWebFront::FRONT_PASSWORD_RESET_CREATE)
            ->middleware(['guest']);

        Route::post('/', [PasswordResetController::class, 'store'])
            ->name(RoutesWebFront::FRONT_PASSWORD_RESET_STORE)
            ->middleware(['guest', 'throttle:password-reset']);

        Route::get('edit', [PasswordResetController::class, 'edit'])
            ->name(RoutesWebFront::FRONT_PASSWORD_RESET_EDIT)
            ->middleware(['signed', 'guest']);

        Route::patch('edit', [PasswordResetController::class, 'update'])
            ->name(RoutesWebFront::FRONT_PASSWORD_RESET_UPDATE)
            ->middleware(['guest']);
    });

    Route::prefix('register')->group(function () {
        Route::get('/', [RegisterController::class, 'show'])
            ->name(RoutesWebFront::FRONT_REGISTER)
            ->middleware(['guest']);

        Route::post('/', [RegisterController::class, 'store'])
            ->name(RoutesWebFront::FRONT_REGISTER_SUBMIT)
            ->middleware(['guest']);
    });

    Route::prefix('activate')->group(function () {
        Route::get('/', [ActivateAccountController::class, 'show'])
            ->name(RoutesWebFront::FRONT_ACTIVATE)
            ->middleware(['auth', 'not-activated']);

        Route::get('verify/{token}', [ActivateAccountController::class, 'activate'])
            ->name(RoutesWebFront::FRONT_ACTIVATE_VERIFY)
            ->middleware(['auth', 'not-activated', 'signed']);

        Route::post('resend', [ActivateAccountController::class, 'resendMail'])
            ->name(RoutesWebFront::FRONT_ACTIVATE_RESEND)
            ->middleware(['auth', 'not-activated', 'throttle:3,1,activation-mail']);
    });
});
