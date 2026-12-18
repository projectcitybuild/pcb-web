<?php

namespace App\Core\Domains\Discord\Data;

final class DiscordWebhookResponse
{
    public function __construct(
        public readonly string $messageId,
        public readonly string $channelId,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return self|null null when the payload does not identify a created message and channel
     */
    public static function fromArray(array $payload): ?self
    {
        $messageId = $payload['id'] ?? null;
        $channelId = $payload['channel_id'] ?? null;

        if (! is_string($messageId) || ! is_string($channelId)) {
            return null;
        }

        return new self(messageId: $messageId, channelId: $channelId);
    }
}
