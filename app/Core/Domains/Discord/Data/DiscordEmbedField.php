<?php

namespace App\Core\Domains\Discord\Data;

class DiscordEmbedField
{
    public function __construct(
        public string $name,
        public string $value,
        public bool $inline = false,
    ) {}

    public function toJson(): array
    {
        return [
            'name' => DiscordTextLimit::apply($this->name, DiscordTextLimit::FIELD_NAME),
            'value' => DiscordTextLimit::apply($this->value, DiscordTextLimit::FIELD_VALUE),
            'inline' => $this->inline,
        ];
    }
}
