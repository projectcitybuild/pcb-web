<?php

namespace App\Domains\AccountDeletion\Notifications;

use App\Core\Data\JobQueue;
use App\Core\Data\NotificationChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The last email sent to the owner, once their details are scrubbed.
 */
final class AccountDeletionCompletedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return [NotificationChannel::MAIL->value];
    }

    public function viaQueues(): array
    {
        return [
            NotificationChannel::MAIL->value => JobQueue::CRITICAL->value,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your account has been deleted')
            ->greeting('Account deleted')
            ->line('Your personal details have now been removed from your account.')
            ->line('A restricted, encrypted copy is kept for a limited time before it is erased.')
            ->line('This is the last email you will receive about this account.');
    }
}
