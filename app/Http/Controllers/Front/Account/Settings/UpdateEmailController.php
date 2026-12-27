<?php

namespace App\Http\Controllers\Front\Account\Settings;

use App\Domains\AccountDeletion\Services\EmailHasher;
use App\Domains\EmailChange\UseCases\SendEmailChangeEmail;
use App\Domains\EmailChange\UseCases\UpdateAccountEmail;
use App\Http\Controllers\WebController;
use App\Http\Requests\Front\Account\AccountChangeEmailRequest;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\EmailChange;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class UpdateEmailController extends WebController
{
    public function show(Request $request): View
    {
        return view('front.pages.account.settings.update-email');
    }

    public function store(
        AccountChangeEmailRequest $request,
        SendEmailChangeEmail $sendVerificationEmail,
    ): RedirectResponse {
        $input = $request->validated();

        $account = $request->user();

        $sendVerificationEmail->execute(
            accountId: $account->id,
            newEmailAddress: $input['email'],
        );

        return redirect()
            ->back()
            ->with(['success' => 'A verification email has been sent to your new email address with a link to complete the email address update']);
    }

    public function update(
        Request $request,
        UpdateAccountEmail $updateAccountEmail
    ): RedirectResponse {
        $token = $request->query->get('token');
        $account = $request->user();

        $changeRequest = is_string($token)
            ? EmailChange::whereToken($token)->whereActive()->first()
            : null;

        if ($changeRequest === null) {
            return redirect()
                ->route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL)
                ->withErrors(['error' => 'Invalid or expired link']);
        }
        if ($changeRequest->account->id !== $account->id) {
            abort(403);
        }
        // Another account may have taken the address since the change was requested.
        if (Account::where('email', $changeRequest->email)->whereKeyNot($account->id)->exists()
            || app(EmailHasher::class)->isAwaitingDeletion($changeRequest->email)
        ) {
            $changeRequest->delete();

            return redirect()
                ->route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL)
                ->withErrors(['error' => 'This email address is already in use']);
        }
        $updateAccountEmail->execute(
            account: $changeRequest->account,
            emailChangeRequest: $changeRequest,
            oldEmail: $account->email,
        );

        return redirect()
            ->route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL)
            ->with(['success' => 'Your email address has been updated']);
    }
}
