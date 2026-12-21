<?php

namespace App\Domains\Backup\Notifications;

use App\Core\Domains\Discord\Data\DiscordAuthor;
use App\Core\Domains\Discord\Data\DiscordEmbed;
use App\Core\Domains\Discord\Data\DiscordEmbedField;
use App\Core\Domains\Discord\Data\DiscordMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Spatie\Backup\Events\UnhealthyBackupWasFound;
use Spatie\Backup\Notifications\BaseNotification;

class UnhealthyBackupWasFoundNotification extends BaseNotification
{
    public function __construct(
        public UnhealthyBackupWasFound $event,
    ) {}

    public function toMail(): MailMessage
    {
        $mailMessage = (new MailMessage)
            ->error()
            ->from(config('backup.notifications.mail.from.address', config('mail.from.address')), config('backup.notifications.mail.from.name', config('mail.from.name')))
            ->subject(trans('backup::notifications.unhealthy_backup_found_subject', ['application_name' => $this->applicationName()]))
            ->line(trans('backup::notifications.unhealthy_backup_found_body', ['application_name' => $this->applicationName(), 'disk_name' => $this->diskName()]));

        foreach ($this->failureLines() as $failureLine) {
            $mailMessage->line('- '.$failureLine);
        }

        $this->backupDestinationProperties()->each(function ($value, $name) use ($mailMessage) {
            $mailMessage->line("{$name}: $value");
        });

        return $mailMessage;
    }

    public function toDiscord(): DiscordMessage
    {
        $fields = $this->backupDestinationProperties()
            ->map(fn ($value, $key) => new DiscordEmbedField(name: $key, value: $value))
            ->values();

        return new DiscordMessage(
            embeds: [
                new DiscordEmbed(
                    title: trans('backup::notifications.unhealthy_backup_found_subject_title', [
                        'application_name' => $this->applicationName(),
                        'problem' => implode("\n", $this->failureLines()),
                    ]),
                    color: 'e32929',
                    author: new DiscordAuthor(
                        name: config('backup.notifications.discord.username'),
                        iconUrl: config('backup.notifications.discord.avatar_url'),
                    ),
                    fields: $fields->toArray(),
                ),
            ],
        );
    }

    /**
     * Each failed health check as "[check] message".
     *
     * @return list<string>
     */
    private function failureLines(): array
    {
        return $this->event->failureMessages
            ->map(fn (array $failure): string => "[{$failure['check']}] {$failure['message']}")
            ->values()
            ->all();
    }
}
