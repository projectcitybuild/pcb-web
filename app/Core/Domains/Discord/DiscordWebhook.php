<?php

namespace App\Core\Domains\Discord;

use App\Core\Domains\Discord\Data\DiscordMessage;
use App\Core\Domains\Discord\Data\DiscordWebhookResponse;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DiscordWebhook
{
    /**
     * @param  bool  $wait  Ask Discord to return the created message (its IDs) instead of 204 No Content
     *
     * @see https://docs.discord.com/developers/resources/webhook#execute-webhook
     */
    public function send(
        string $url,
        DiscordMessage $message,
        bool $wait,
    ): ?DiscordWebhookResponse {
        throw_if(
            blank($message->content) && empty($message->embeds),
            new HttpException(400, 'At least content or embeds must be specified'),
        );

        $request = Http::asJson();

        if ($wait) {
            $request = $request->withQueryParameters(['wait' => 'true']);
        }

        $response = $request
            ->post($url, $message->toJson())
            ->throwIfClientError()
            ->throwIfServerError();

        if (! $wait) {
            return null;
        }

        return DiscordWebhookResponse::fromArray($response->json() ?? []);
    }
}
