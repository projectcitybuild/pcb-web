<?php

namespace App\Http\Controllers\Front\Auth;

use App\Domains\PasswordReset\UseCases\ResetAccountPassword;
use App\Domains\PasswordReset\UseCases\SendPasswordResetEmail;
use App\Http\Controllers\WebController;
use App\Http\Requests\Front\Auth\ResetPasswordRequest;
use App\Http\Requests\Front\Auth\SendPasswordEmailRequest;
use App\Http\Routes\RoutesWebFront;
use App\Models\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class PasswordResetController extends WebController
{
    public function create(): View
    {
        return view('front.pages.auth.password-reset.form');
    }

    public function store(
        SendPasswordEmailRequest $request,
        SendPasswordResetEmail $sendPasswordResetEmail,
    ): RedirectResponse {
        $input = $request->validated();

        $sendPasswordResetEmail->execute(email: $input['email']);

        return redirect()
            ->back()
            ->with(['success' => 'If an account exists for that email address, password reset instructions have been sent.']);
    }

    public function edit(Request $request): View|RedirectResponse
    {
        $token = $request->query->get('token');

        if ($token === null) {
            return redirect()
                ->route(RoutesWebFront::FRONT_PASSWORD_RESET_CREATE)
                ->withErrors(['error' => 'Invalid URL. Please try again']);
        }

        $passwordReset = PasswordReset::whereToken($token)
            ->whereActive()
            ->first();

        if ($passwordReset === null) {
            return redirect()
                ->route(RoutesWebFront::FRONT_PASSWORD_RESET_CREATE)
                ->withErrors(['error' => 'URL is invalid or has expired. Please try again']);
        }

        return view('front.pages.auth.password-reset.set-password', [
            'passwordToken' => $token,
        ]);
    }

    public function update(
        ResetPasswordRequest $request,
        ResetAccountPassword $resetAccountPassword,
    ): RedirectResponse {
        $input = $request->validated();

        $resetAccountPassword->execute(
            token: $input['password_token'],
            newPassword: $input['password'],
        );

        return redirect()
            ->route(RoutesWebFront::FRONT_LOGIN)
            ->with('success', 'Your password has been reset. Please login');
    }
}
