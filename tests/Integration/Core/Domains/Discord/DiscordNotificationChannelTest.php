<?php

use App\Core\Data\NotificationChannel;
use App\Core\Domains\Discord\Data\DiscordMessage;
use App\Core\Domains\Discord\Data\DiscordWebhookResponse;
use App\Core\Domains\Discord\DiscordNotificationChannel;
use App\Models\Account;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification as BaseNotification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

const DISCORD_CHANNEL_TEST_WEBHOOK_URL = 'https://discord.example.test/api/webhooks/1/token';

function discordTestNotification(): BaseNotification
{
    return new class extends BaseNotification
    {
        public function via(object $notifiable): array
        {
            return [NotificationChannel::DISCORD->value];
        }

        public function toDiscord(object $notifiable): DiscordMessage
        {
            return new DiscordMessage(content: 'A staff application was submitted');
        }
    };
}

it('delivers the notification to the routed webhook through the discord channel', function () {
    Http::fake([DISCORD_CHANNEL_TEST_WEBHOOK_URL.'?wait=true' => Http::response(['id' => '111111111111111111', 'channel_id' => '222222222222222222'])]);

    Notification::route(NotificationChannel::DISCORD->value, DISCORD_CHANNEL_TEST_WEBHOOK_URL)
        ->notifyNow(discordTestNotification());

    Http::assertSent(fn (Request $request): bool => $request->url() === DISCORD_CHANNEL_TEST_WEBHOOK_URL.'?wait=true'
        && $request['content'] === 'A staff application was submitted');
});

it('returns the created message identifiers', function () {
    Http::fake([DISCORD_CHANNEL_TEST_WEBHOOK_URL.'?wait=true' => Http::response(['id' => '111111111111111111', 'channel_id' => '222222222222222222'])]);
    $notifiable = (new AnonymousNotifiable)->route(NotificationChannel::DISCORD->value, DISCORD_CHANNEL_TEST_WEBHOOK_URL);

    $response = app(DiscordNotificationChannel::class)->send($notifiable, discordTestNotification());

    expect($response)->toEqual(new DiscordWebhookResponse(messageId: '111111111111111111', channelId: '222222222222222222'));
});

it('sends nothing when the notifiable has no Discord route', function () {
    Http::fake([]);

    $response = app(DiscordNotificationChannel::class)->send(Account::factory()->make(), discordTestNotification());

    expect($response)->toBeNull();
    Http::assertNothingSent();
});
