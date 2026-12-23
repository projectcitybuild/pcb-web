<?php

namespace App\Core\Domains\Discord;

use App\Core\Data\NotificationChannel;
use App\Core\Domains\Discord\Data\DiscordMessage;
use Illuminate\Notifications\Notification;
use LogicException;

class DiscordNotificationChannel
{
    public function __construct(
        private readonly DiscordWebhook $discordWebhook,
    ) {}

    public function send($notifiable, Notification $notification)
    {
        if (! $url = $notifiable->routeNotificationFor(NotificationChannel::DISCORD->value, $notification)) {
            return;
        }

        if (! method_exists($notification, 'toDiscord')) {
            throw new LogicException($notification::class.' has no toDiscord method');
        }

        /** @var DiscordMessage $payload */
        $payload = $notification->toDiscord($notifiable);

        return $this->discordWebhook->send($url, $payload, wait: true);
    }
}
