<?php

namespace App\Domains\PasswordReset\UseCases;

use App\Core\Support\Laravel\SignedURL\SignedURLGenerator;
use App\Core\Utilities\SecureTokenGenerator;
use App\Domains\PasswordReset\Notifications\AccountPasswordResetNotification;
use App\Models\Account;
use App\Models\PasswordReset;
use Illuminate\Support\Carbon;

final class SendPasswordResetEmail
{
    private const RESEND_COOLDOWN_MINUTES = 2;

    public function __construct(
        private readonly SecureTokenGenerator $tokenGenerator,
        private readonly SignedURLGenerator $signedURLGenerator,
    ) {}

    /**
     * Sends a reset email if the email belongs to an account. Does nothing otherwise,
     * so callers cannot tell whether the account exists.
     */
    public function execute(string $email): void
    {
        $account = Account::whereEmail($email)->first();

        if ($account === null || $this->isWithinResendCooldown($account)) {
            return;
        }

        $token = $this->tokenGenerator->make();

        PasswordReset::create([
            'email' => $email,
            'token' => $token,
            'account_id' => $account->id,
            'created_at' => Carbon::now(),
            'expires_at' => now()->addMinutes(20),
        ]);

        $passwordResetURL = $this->signedURLGenerator->make(
            routeName: 'front.password-reset.edit',
            parameters: ['token' => $token],
        );

        $account->notify(
            new AccountPasswordResetNotification(passwordResetURL: $passwordResetURL)
        );
    }

    private function isWithinResendCooldown(Account $account): bool
    {
        return PasswordReset::query()
            ->where('account_id', $account->id)
            ->where('created_at', '>', Carbon::now()->subMinutes(self::RESEND_COOLDOWN_MINUTES))
            ->exists();
    }
}
