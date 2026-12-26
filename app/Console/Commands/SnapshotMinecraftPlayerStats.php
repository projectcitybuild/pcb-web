<?php

namespace App\Console\Commands;

use App\Domains\MinecraftStats\UseCases\SnapshotPlayerStats;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

final class SnapshotMinecraftPlayerStats extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'minecraft-stats:snapshot';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Keeps the stat totals of players as they were at the end of yesterday';

    public function handle(SnapshotPlayerStats $snapshotPlayerStats): int
    {
        $count = $snapshotPlayerStats->execute(CarbonImmutable::yesterday('UTC'));

        $this->info("Added {$count} snapshots.");

        return self::SUCCESS;
    }
}
