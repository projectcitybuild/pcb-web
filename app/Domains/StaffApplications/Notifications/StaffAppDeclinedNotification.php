<?php

namespace App\Domains\StaffApplications\Notifications;

use App\Core\Data\JobQueue;
use App\Core\Data\NotificationChannel;
use App\Models\StaffApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class StaffAppDeclinedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly StaffApplication $staffApplication,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return [NotificationChannel::MAIL->value];
    }

    /**
     * @return array<string, string>
     */
    public function viaQueues(): array
    {
        return [NotificationChannel::MAIL->value => JobQueue::INTERACTIVE->value];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your staff application was unsuccessful')
            ->greeting('Hi '.$this->staffApplication->account->username.',')
            ->line('Thank you for applying. Unfortunately your staff application was not successful for the following reason:')
            ->line($this->staffApplication->denied_reason)
            ->line('If you would like further feedback, please reach out to a member of staff.');
    }
}
