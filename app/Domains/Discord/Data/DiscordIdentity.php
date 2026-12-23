<?php

namespace App\Domains\Discord\Data;

final readonly class DiscordIdentity
{
    public function __construct(
        public string $userId,
        public string $username,
    ) {}
}
