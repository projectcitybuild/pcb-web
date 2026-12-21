<?php

namespace App\Domains\EmailChange\UseCases;

use App\Core\Data\NotificationChannel;
use App\Domains\EmailChange\Notifications\EmailChangedNotification;
use App\Models\Account;
use App\Models\EmailChange;
use App\Models\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

final class UpdateAccountEmail
{
    public function execute(
        Account $account,
        EmailChange $emailChangeRequest,
        string $oldEmail,
    ) {
        $newEmail = $emailChangeRequest->email;

        DB::transaction(function () use ($account, $emailChangeRequest) {
            $account->email = $emailChangeRequest->email;
            $account->save();

            $emailChangeRequest->delete();

            // Reset links were sent to the old address, which no longer controls the account.
            PasswordReset::where('account_id', $account->id)
                ->whereActive()
                ->update(['expires_at' => now()]);
        });

        Notification::route(channel: NotificationChannel::MAIL->value, route: $oldEmail)->notify(
            new EmailChangedNotification(newEmail: $newEmail),
        );
    }
}
