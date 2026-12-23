<?php

namespace App\Console\Commands;

use App\Domains\Milestones\UseCases\RecordReachedMilestones;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('milestones:record')]
#[Description('Record milestones that accounts have reached')]
final class RecordReachedMilestonesCommand extends Command
{
    public function handle(RecordReachedMilestones $recordReachedMilestones): int
    {
        $count = $recordReachedMilestones->execute();

        $this->info("Recorded {$count} reached milestones.");

        return self::SUCCESS;
    }
}
