<?php

namespace Database\Seeders;

use App\Domains\Donations\UseCases\GetAnnualDonationStats;
use App\Models\Account;
use App\Models\BuilderRankApplication;
use App\Models\CommandExecution;
use App\Models\Donation;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use App\Models\MinecraftPlayerTeleport;
use App\Models\MinecraftPlayerWorldTime;
use App\Models\MinecraftVote;
use App\Models\MinecraftWarp;
use App\Models\MinecraftWorld;
use App\Models\Payment;
use App\Models\Server;
use Carbon\CarbonImmutable;
use Database\Seeders\Concerns\MakesPlayerSessions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Data for the Analyze pages: players who joined recently, and where everybody went.
 *
 * This can also run alone on a database that was seeded before. Every run adds more players and visits.
 */
class AnalyticsSeeder extends Seeder
{
    use MakesPlayerSessions;

    /**
     * Longer than the 12 weeks for which the retention page shows new players.
     */
    private const JOINED_WITHIN_DAYS = 100;

    private const VISITED_WITHIN_DAYS = 90;

    /**
     * How often players go to each world, by its place in the list of worlds.
     */
    private const WORLD_WEIGHTS = [10, 6, 2];

    public function run(): void
    {
        $serverId = Server::query()->value('id');
        $worlds = MinecraftWorld::query()->orderBy('id')->limit(count(self::WORLD_WEIGHTS))->get();
        $warpNames = MinecraftWarp::query()->orderBy('id')->pluck('name');

        if ($serverId === null || $worlds->count() < 2 || $warpNames->isEmpty()) {
            throw new RuntimeException('Create a server, two worlds and a warp before seeding analytics.');
        }

        $this->createNewPlayers($serverId, $worlds);
        $this->createVisits($serverId, $worlds, $warpNames->all());
        $this->createWorldTimes($worlds);

        Cache::forget(GetAnnualDonationStats::CACHE_KEY);
    }

    /**
     * @param  Collection<int, MinecraftWorld>  $worlds
     */
    private function createNewPlayers(int $serverId, Collection $worlds): void
    {
        $today = CarbonImmutable::today();

        for ($daysAgo = self::JOINED_WITHIN_DAYS; $daysAgo >= 1; $daysAgo--) {
            $joinDay = $today->subDays($daysAgo);

            // Slowly more players join each day
            $joining = random_int(0, $daysAgo > self::JOINED_WITHIN_DAYS / 2 ? 4 : 6);
            for ($index = 0; $index < $joining; $index++) {
                $this->createNewPlayer($serverId, $worlds, $joinDay);
            }
        }
    }

    /**
     * @param  Collection<int, MinecraftWorld>  $worlds
     */
    private function createNewPlayer(int $serverId, Collection $worlds, CarbonImmutable $joinDay): void
    {
        $firstSession = $this->makeSession(0, $serverId, $joinDay);
        if ($firstSession === null) {
            return;
        }

        $joinedAt = CarbonImmutable::parse($firstSession['starts_at']);
        // How many days they keep playing after they join
        $staysForDays = match ($this->weightedKey(['once' => 45, 'week' => 20, 'month' => 20, 'stays' => 15])) {
            'once' => 0,
            'week' => random_int(1, 7),
            'month' => random_int(8, 30),
            'stays' => self::JOINED_WITHIN_DAYS,
        };
        $sessions = [$firstSession];
        for ($day = 1; $day <= $staysForDays && $joinDay->addDays($day)->lte(CarbonImmutable::today()); $day++) {
            if ($this->playsOn($joinDay->addDays($day), 45)) {
                $sessions[] = $this->makeSession(0, $serverId, $joinDay->addDays($day));
            }
        }
        $sessions = array_values(array_filter($sessions));

        $returned = count($sessions) > 1;
        $isLinked = $this->chance($returned ? 60 : 8);
        $hasApplied = $isLinked && $this->chance($returned ? 55 : 5);
        $hasHome = $this->chance($isLinked ? 70 : ($returned ? 25 : 3));
        $hasVoted = $this->chance($hasHome ? 55 : 5);
        $hasPaid = $isLinked && $this->chance($hasVoted ? 30 : 4);

        $playTime = array_sum(array_column($sessions, 'seconds'));
        $lastSeenAt = $sessions[count($sessions) - 1]['ends_at'];
        $player = MinecraftPlayer::factory()->create([
            'account_id' => $isLinked ? Account::factory()->create(['created_at' => $joinedAt])->id : null,
            'play_time' => $playTime,
            'afk_time' => intdiv($playTime, 10),
            'sessions' => count($sessions),
            'blocks_placed' => intdiv($playTime, random_int(4, 40)),
            'blocks_destroyed' => intdiv($playTime, random_int(4, 40)),
            'blocks_travelled' => $playTime * random_int(1, 4),
            'deaths' => intdiv($playTime, 5000),
            'mob_kills' => intdiv($playTime, 300),
            'player_kills' => 0,
            'last_connected_at' => $lastSeenAt,
            'last_seen_at' => $lastSeenAt,
            'created_at' => $joinedAt,
            'updated_at' => $lastSeenAt,
        ]);
        MinecraftPlayerSession::query()->insert(array_map(
            fn (array $session): array => [...$session, 'player_id' => $player->id],
            $sessions,
        ));

        if ($hasApplied) {
            $application = BuilderRankApplication::factory();
            ($this->chance(75) ? $application->approved() : $application->denied())->create([
                'account_id' => $player->account_id,
                'minecraft_alias' => $player->alias,
                'closed_at' => $lastSeenAt,
                'created_at' => $lastSeenAt,
                'updated_at' => $lastSeenAt,
            ]);
        }
        if ($hasHome) {
            MinecraftHome::factory()->create([
                'player_id' => $player->id,
                'world_id' => $worlds->random()->id,
                'created_at' => $lastSeenAt,
                'updated_at' => $lastSeenAt,
            ]);
        }
        if ($hasVoted) {
            MinecraftVote::factory()->count(random_int(1, 5))->create([
                'server_id' => $serverId,
                'player_id' => $player->id,
                'voted_at' => $lastSeenAt,
            ]);
        }
        if ($hasPaid) {
            $this->createDonation((int) $player->account_id, $lastSeenAt);
        }
    }

    private function createDonation(int $accountId, string $paidAt): void
    {
        $amount = random_int(1, 6) * 500;
        $payment = Payment::factory()->create([
            'account_id' => $accountId,
            'paid_currency' => 'usd',
            'paid_unit_amount' => $amount,
            'original_currency' => 'usd',
            'original_unit_amount' => $amount,
            'unit_quantity' => 1,
            // Some customers get half of their money back
            'refunded_amount' => $this->chance(15) ? intdiv($amount, 2) : 0,
            'created_at' => $paidAt,
            'updated_at' => $paidAt,
        ]);

        Donation::factory()->create([
            'account_id' => $accountId,
            'payment_id' => $payment->id,
            'amount' => $amount,
            'created_at' => $paidAt,
            'updated_at' => $paidAt,
        ]);
    }

    /**
     * Teleports between worlds and `/warp` commands, during sessions that exist.
     *
     * @param  Collection<int, MinecraftWorld>  $worlds
     * @param  non-empty-list<string>  $warpNames
     */
    private function createVisits(int $serverId, Collection $worlds, array $warpNames): void
    {
        // Each used warp is less popular than the one before it, and the other half is never used.
        $usedWarps = array_slice($warpNames, 0, (int) ceil(count($warpNames) / 2));
        $warpWeights = array_map(fn (int $index): int => intdiv(100, $index + 1), array_keys($usedWarps));
        $worldWeights = array_slice(self::WORLD_WEIGHTS, 0, $worlds->count());

        MinecraftPlayerSession::query()
            ->where('starts_at', '>=', CarbonImmutable::today()->subDays(self::VISITED_WITHIN_DAYS))
            ->whereNotNull('ends_at')
            ->chunkById(500, function (Collection $sessions) use ($serverId, $worlds, $worldWeights, $usedWarps, $warpWeights): void {
                $teleports = [];
                $commands = [];

                foreach ($sessions as $session) {
                    $world = $worlds[$this->weightedKey($worldWeights)];

                    for ($index = random_int(0, 3); $index > 0; $index--) {
                        $destination = $worlds[$this->weightedKey($worldWeights)];
                        $teleports[] = [
                            'id' => (string) Str::uuid(),
                            'player_id' => $session->player_id,
                            'server_id' => $serverId,
                            ...$this->location('from', $world),
                            ...$this->location('to', $destination),
                            'teleported_at' => $this->momentDuring($session)->format('Y-m-d H:i:s.v'),
                        ];
                        $world = $destination;
                    }

                    for ($index = random_int(0, 2); $index > 0; $index--) {
                        $name = $usedWarps[$this->weightedKey($warpWeights)];
                        $commands[] = [
                            'id' => (string) Str::uuid(),
                            'player_id' => $session->player_id,
                            'actor_type' => 'player',
                            'command_root' => 'warp',
                            // Sometimes the name is mistyped
                            'command_input' => 'warp '.($this->chance(4) ? $name.'x' : $name),
                            'was_op' => false,
                            // Servers do not report whether a command worked
                            'outcome' => 'unknown',
                            'created_at' => $this->momentDuring($session)->toDateTimeString(),
                        ];
                    }
                }

                MinecraftPlayerTeleport::query()->insert($teleports);
                CommandExecution::query()->insert($commands);
            });
    }

    /**
     * Splits the recorded playtime of each player over the worlds.
     *
     * @param  Collection<int, MinecraftWorld>  $worlds
     */
    private function createWorldTimes(Collection $worlds): void
    {
        $worldTimes = [];
        $playTimes = MinecraftPlayerSession::query()
            ->selectRaw('player_id, SUM(seconds) AS seconds')
            ->groupBy('player_id')
            ->toBase()
            ->pluck('seconds', 'player_id');

        foreach ($playTimes as $playerId => $seconds) {
            foreach ($worlds as $index => $world) {
                $worldSeconds = (int) ($seconds * self::WORLD_WEIGHTS[$index] / array_sum(self::WORLD_WEIGHTS));
                // The first world is for building, and the others are mostly survival.
                $creativePercent = $index === 0 ? 90 : 10;
                $creativeSeconds = intdiv($worldSeconds * $creativePercent, 100);
                $worldTimes[] = [
                    'player_id' => $playerId,
                    'world_id' => $world->id,
                    'creative_time' => $creativeSeconds,
                    'survival_time' => $worldSeconds - $creativeSeconds,
                    'adventure_time' => 0,
                    'spectator_time' => 0,
                ];
            }
        }

        foreach (array_chunk($worldTimes, 1000) as $chunk) {
            MinecraftPlayerWorldTime::query()->insertOrIgnore($chunk);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function location(string $end, MinecraftWorld $world): array
    {
        return [
            "{$end}_world_id" => $world->id,
            "{$end}_world_name" => $world->name,
            "{$end}_x" => random_int(-5000, 5000),
            "{$end}_y" => random_int(60, 120),
            "{$end}_z" => random_int(-5000, 5000),
            "{$end}_pitch" => 0,
            "{$end}_yaw" => random_int(-180, 180),
        ];
    }

    private function momentDuring(MinecraftPlayerSession $session): CarbonImmutable
    {
        return CarbonImmutable::instance($session->starts_at)->addSeconds(random_int(0, (int) $session->seconds));
    }

    private function chance(int $percent): bool
    {
        return random_int(1, 100) <= $percent;
    }
}
