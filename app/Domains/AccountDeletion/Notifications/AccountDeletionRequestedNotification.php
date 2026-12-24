<?php

namespace App\Domains\AccountDeletion\Notifications;

use App\Core\Data\JobQueue;
use App\Core\Data\NotificationChannel;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the owner, so that a deletion made from a hijacked account does not go unnoticed.
 */
final class AccountDeletionRequestedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly CarbonInterface $scrubDueAt) {}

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
            ->subject('Your account is being deleted')
            ->greeting('Account deletion')
            ->line('Your account is now locked, and your personal details will be removed on '.$this->scrubDueAt->format('j F Y').' (UTC).')
            ->line('If you did not request this or have changed your mind, please contact staff before then.');
    }
}
