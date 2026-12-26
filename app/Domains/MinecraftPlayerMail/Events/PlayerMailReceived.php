<?php

namespace App\Domains\MinecraftPlayerMail\Events;

use App\Domains\MinecraftPlayerMail\Data\MailCategory;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Players received new mail. The servers that the players are online on tell them.
 */
class PlayerMailReceived
{
    use Dispatchable;

    /**
     * @param  list<int>  $playerIds
     */
    public function __construct(
        public array $playerIds,
        public MailCategory $category,
        public string $senderName,
    ) {}
}
