<?php

namespace App\Domains\MinecraftEventBus\Data;

use App\Domains\MinecraftPlayerMail\Data\MailCategory;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;

#[SchemaName('MinecraftServerMailEventData')]
class ServerMailEventData extends Data
{
    /**
     * @param  list<string>  $player_uuids  The recipients that were online on the server
     */
    public function __construct(
        public array $player_uuids,
        public MailCategory $category,
        public string $sender,
    ) {}
}
