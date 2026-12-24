<?php

namespace App\Domains\AccountDeletion\Services;

use App\Models\Account;
use App\Models\MinecraftRegistration;
use App\Models\PasswordReset;
use Laravel\Passport\Passport;

/**
 * Removes every outstanding link, code and token that could be used to get into or change an account.
 */
final class RevokeAccountCredentials
{
    public function execute(Account $account, string $email): void
    {
        $account->activations()->delete();
        $account->emailChangeRequests()->delete();
        PasswordReset::where('account_id', $account->id)->delete();
        MinecraftRegistration::where('email', $email)->delete();

        Passport::refreshToken()->newQuery()
            ->whereIn('access_token_id', Passport::token()->newQuery()->select('id')->where('user_id', $account->id))
            ->delete();
        Passport::token()->newQuery()->where('user_id', $account->id)->delete();
        Passport::authCode()->newQuery()->where('user_id', $account->id)->delete();
        Passport::deviceCode()->newQuery()->where('user_id', $account->id)->delete();
    }
}
