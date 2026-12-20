<?php

namespace App\Domains\StaffApplications\Notifications;

use App\Core\Data\JobQueue;
use App\Core\Data\NotificationChannel;
use App\Http\Routes\RoutesWebFront;
use App\Models\StaffApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class StaffAppApprovedNotification extends Notification implements ShouldQueue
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
            ->subject('Your staff application was successful')
            ->greeting('Hi '.$this->staffApplication->account->username.',')
            ->line('Congratulations, your staff application has been accepted.')
            ->line('A member of staff will contact you on Discord about the next steps, which may include an interview or trial period before your appointment is confirmed.')
            ->action(
                text: 'View Application',
                url: route(RoutesWebFront::FRONT_STAFF_APPLY_STATUS, $this->staffApplication),
            );
    }
}
