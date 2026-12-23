<?php

namespace App\Http\Controllers\Front\Account\Settings;

use App\Core\Domains\Discord\DiscordRoleSyncDispatcher;
use App\Domains\Discord\Exceptions\DiscordAccountAlreadyLinkedException;
use App\Domains\Discord\Exceptions\DiscordIdentityUnverifiedException;
use App\Domains\Discord\Services\DiscordOAuthClient;
use App\Domains\Discord\UseCases\DisconnectDiscordAccount;
use App\Domains\Discord\UseCases\LinkDiscordAccount;
use App\Http\Controllers\WebController;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\ExternalAccount;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class DiscordAccountController extends WebController
{
    public function show(Request $request): View
    {
        $account = $this->account($request);
        $externalAccount = $account->externalAccounts()
            ->where('provider', ExternalAccount::PROVIDER_DISCORD)
            ->first();

        return view('front.pages.account.settings.discord', compact('externalAccount'));
    }

    public function connect(Request $request, DiscordOAuthClient $discordOAuthClient): RedirectResponse
    {
        abort_unless($discordOAuthClient->canAuthorize(), 503, 'Discord account linking is not configured.');

        $state = Str::random(40);
        $request->session()->put('discord.oauth_state', $state);

        return redirect()->away($discordOAuthClient->authorizationUrl($state));
    }

    public function callback(
        Request $request,
        DiscordOAuthClient $discordOAuthClient,
        LinkDiscordAccount $linkDiscordAccount,
    ): RedirectResponse {
        $expectedState = $request->session()->pull('discord.oauth_state');
        $receivedState = $this->stringQuery($request, 'state');

        if (! is_string($expectedState) || ! hash_equals($expectedState, $receivedState)) {
            return $this->linkingFailed('Discord account verification could not be completed. Please try again.');
        }

        if ($request->query('error') !== null) {
            return $this->linkingFailed('Discord account linking was cancelled.');
        }

        abort_unless($discordOAuthClient->canVerifyIdentity(), 503, 'Discord account linking is not configured.');

        $code = $this->stringQuery($request, 'code');
        if ($code === '') {
            return $this->linkingFailed('Discord did not provide an authorization code. Please try again.');
        }

        $account = $this->account($request);

        try {
            $linkDiscordAccount->execute($account, $discordOAuthClient->identityFor($code));
        } catch (DiscordIdentityUnverifiedException $exception) {
            Log::warning('Discord account linking could not verify the remote identity.', [
                'account_id' => $account->getKey(),
                'reason' => $exception->getMessage(),
                'exception_class' => ($exception->getPrevious() ?? $exception)::class,
            ]);

            return $this->linkingFailed('Discord account verification failed. Please try again later.');
        } catch (DiscordAccountAlreadyLinkedException) {
            return $this->linkingFailed('This Discord account is already linked, or your account already has a different Discord account linked.');
        }

        return to_route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->with('success', 'Your Discord account has been linked.');
    }

    public function unlink(
        Request $request,
        DisconnectDiscordAccount $disconnectDiscordAccount,
    ): RedirectResponse {
        $account = $this->account($request);
        $discordUserId = $disconnectDiscordAccount->execute($account);

        return to_route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->with('success', $discordUserId === null
                ? 'No Discord account was linked.'
                : 'Your Discord account has been unlinked.');
    }

    public function sync(Request $request, DiscordRoleSyncDispatcher $dispatcher): RedirectResponse
    {
        $account = $this->account($request);
        $discordUserId = $account->externalAccounts()
            ->where('provider', ExternalAccount::PROVIDER_DISCORD)
            ->value('provider_user_id');

        if (! is_string($discordUserId)) {
            return to_route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
                ->with('error', 'Link a Discord account before requesting a role sync.');
        }

        $dispatcher->dispatchForDiscordUserId($discordUserId);

        return to_route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->with('success', 'A Discord role sync has been queued.');
    }

    private function linkingFailed(string $message): RedirectResponse
    {
        return to_route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)->with('error', $message);
    }

    /**
     * A query value that Discord sends as a string, or an empty string when it is missing or not a string.
     */
    private function stringQuery(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? $value : '';
    }

    private function account(Request $request): Account
    {
        $account = $request->user();
        abort_unless($account instanceof Account, 401);

        return $account;
    }
}
