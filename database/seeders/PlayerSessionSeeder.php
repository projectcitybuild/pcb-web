<?php

namespace Database\Seeders;

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use App\Models\Server;
use Carbon\CarbonImmutable;
use Database\Seeders\Concerns\MakesPlayerSessions;
use Illuminate\Database\Seeder;

class PlayerSessionSeeder extends Seeder
{
    use MakesPlayerSessions;

    /**
     * Long enough to compare the last 30 days with the days before them.
     */
    private const DAYS = 120;

    public function run(): void
    {
        $serverId = Server::query()->value('id');
        $today = CarbonImmutable::today();
        $playerIndex = 0;

        MinecraftPlayer::query()
            ->select('id')
            ->chunkById(100, function ($players) use ($serverId, $today, &$playerIndex): void {
                $sessions = [];

                foreach ($players as $player) {
                    // The percentage of days they play, and how many days ago they stopped
                    [$percent, $stoppedDaysAgo] = match ($playerIndex++ % 10) {
                        0, 1 => [70, 0],
                        2, 3, 4 => [20, 0],
                        5 => [50, random_int(15, 30)],
                        default => [5, 0],
                    };

                    for ($daysAgo = self::DAYS; $daysAgo >= $stoppedDaysAgo; $daysAgo--) {
                        $day = $today->subDays($daysAgo);
                        if ($this->playsOn($day, $percent)) {
                            $sessions[] = $this->makeSession($player->id, $serverId, $day);
                        }
                    }
                }

                foreach (array_chunk(array_filter($sessions), 1000) as $chunk) {
                    MinecraftPlayerSession::query()->insert($chunk);
                }
            });
    }
}
