<?php

namespace App\Console\Commands;

use App\Domains\MinecraftPlayers\Services\MinecraftPlayerPresence;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('minecraft:close-stale-sessions')]
final class CloseStaleMinecraftSessions extends Command
{
    public function handle(MinecraftPlayerPresence $presence): int
    {
        $closed = $presence->closeStaleSessions();
        $this->info("Closed {$closed} stale sessions");

        return self::SUCCESS;
    }
}
