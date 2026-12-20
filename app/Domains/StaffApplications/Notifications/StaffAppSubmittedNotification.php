<?php

namespace App\Domains\StaffApplications\Notifications;

use App\Core\Data\JobQueue;
use App\Core\Data\NotificationChannel;
use App\Core\Domains\Discord\Data\DiscordAuthor;
use App\Core\Domains\Discord\Data\DiscordEmbed;
use App\Core\Domains\Discord\Data\DiscordEmbedField;
use App\Core\Domains\Discord\Data\DiscordMessage;
use App\Core\Domains\Discord\Data\DiscordPoll;
use App\Core\Domains\Discord\Data\DiscordPollMedia;
use App\Domains\ReviewDiscussions\Services\ReviewThreadLinker;
use App\Domains\StaffApplications\Data\PcbService;
use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\StaffApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use Throwable;

final class StaffAppSubmittedNotification extends Notification implements ShouldQueue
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
        return [NotificationChannel::MAIL->value, NotificationChannel::DISCORD->value];
    }

    /**
     * @return array<string, string>
     */
    public function viaQueues(): array
    {
        return [
            NotificationChannel::MAIL->value => JobQueue::INTERACTIVE->value,
            NotificationChannel::DISCORD->value => JobQueue::DEFAULT->value,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your staff application has been received')
            ->greeting('Hi '.$this->staffApplication->account->username.',')
            ->line('Thank you for applying to join the Project City Build staff team.')
            ->line('Your application will be reviewed by the staff team. If we need more information, a member of staff will contact you on Discord within 7 days.')
            ->action(
                text: 'Check Application Status',
                url: route(RoutesWebFront::FRONT_STAFF_APPLY_STATUS, $this->staffApplication),
            );
    }

    public function failed(Throwable $exception): void
    {
        app(ReviewThreadLinker::class)->markFailedIfNotLinked($this->staffApplication);
    }

    public function toDiscord(object $notifiable): DiscordMessage
    {
        $application = $this->staffApplication;
        $roleId = config('discord.staff_application_review_role_id');
        $mention = $roleId ? "<@&{$roleId}> " : '';

        return new DiscordMessage(
            content: $mention.'A staff application has arrived. Please discuss it in this thread and vote on the poll below. Once a decision is reached, use the link to approve or deny the application.',
            threadName: Str::limit("{$application->minecraft_alias} ({$application->team->humanReadable()})", 100),
            poll: new DiscordPoll(
                question: 'Accept?',
                answers: [
                    new DiscordPollMedia(text: 'Yes', emojiName: '✅'),
                    new DiscordPollMedia(text: 'No', emojiName: '❌'),
                ],
                durationInHours: 7 * 24,
            ),
            embeds: [
                new DiscordEmbed(
                    title: 'Staff Application',
                    url: route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_SHOW, $application),
                    author: new DiscordAuthor(name: $application->minecraft_alias),
                    fields: [
                        new DiscordEmbedField(name: 'Team', value: $application->team->humanReadable(), inline: true),
                        new DiscordEmbedField(name: 'Discord', value: $application->discord_username, inline: true),
                        new DiscordEmbedField(name: 'Age', value: (string) $application->age, inline: true),
                        new DiscordEmbedField(name: 'Timezone', value: $application->timezone, inline: true),
                        new DiscordEmbedField(
                            name: 'Uses',
                            value: collect($application->services_used)
                                ->map(fn (string $service) => PcbService::tryFrom($service)?->humanReadable() ?? $service)
                                ->implode(', '),
                            inline: true,
                        ),
                        new DiscordEmbedField(name: 'Previously banned', value: $application->has_been_banned ? 'Yes' : 'No', inline: true),
                        new DiscordEmbedField(name: 'Recommended by', value: Str::limit($application->recommended_by, 200)),
                        new DiscordEmbedField(name: 'Motivation', value: Str::limit($application->motivation, 500)),
                    ],
                ),
            ],
        );
    }
}
