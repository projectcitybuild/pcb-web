<?php

namespace App\Domains\MinecraftEventBus\Events;

use App\Domains\MinecraftPlayerMail\Data\MailCategory;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Players received new mail. The servers that the players are online on tell them.
 */
class PlayerMailReceived implements ShouldDispatchAfterCommit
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
