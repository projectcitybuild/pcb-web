<?php

namespace App\Http\Data\Api\v3\Server;

use App\Domains\MinecraftEventBus\Data\ServerEventType;
use App\Domains\MinecraftEventBus\Data\ServerMailEventData;
use App\Models\MinecraftServerEvent;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;

#[SchemaName('MinecraftServerEventData')]
class MinecraftServerEventData extends Data
{
    /**
     * @param  string|null  $key  What changed, such as a player's UUID. Events with the same type and key are repeats
     * @param  ServerMailEventData|null  $mail  Only for `mail_received`
     */
    public function __construct(
        public int $id,
        public ServerEventType $type,
        public ?string $key,
        public ?ServerMailEventData $mail,
    ) {}

    public static function fromModel(MinecraftServerEvent $event): self
    {
        return new self(
            id: $event->id,
            type: $event->type,
            key: $event->key,
            mail: $event->type === ServerEventType::MAIL_RECEIVED ? ServerMailEventData::from($event->payload) : null,
        );
    }
}
