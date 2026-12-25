<?php

namespace App\Console\Commands;

use App\Domains\MinecraftEventBus\Services\ServerEventQueue;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('minecraft:prune-server-events')]
final class PruneMinecraftServerEvents extends Command
{
    public function handle(ServerEventQueue $events): int
    {
        $removed = $events->removeExpired();
        $this->info("Removed {$removed} expired server events");

        return self::SUCCESS;
    }
}
