<?php

namespace App\Http\Controllers\Front;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftStats\Queries\PlayerProfileStatsQuery;
use App\Models\MinecraftPlayer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\View\View;

class PublicProfileController
{
    public function __construct(
        private readonly PlayerProfileStatsQuery $profileStats,
    ) {}

    public function show(MinecraftUUID $uuid): View
    {
        $player = MinecraftPlayer::query()
            ->with([
                'account.roles',
                'account.badges' => function (Relation $query): void {
                    $query->where('list_hidden', false);
                },
            ])
            ->whereUuid($uuid)
            ->firstOrFail();

        $today = Carbon::today();
        $firstDay = $today->copy()->subDays(364);
        $activeDates = $this->profileStats->activeDates($player, $firstDay, $today);
        $activeDateLookup = array_fill_keys($activeDates->all(), true);

        $activityWeeks = [];
        $weekStart = $firstDay->copy()->startOfWeek(Carbon::MONDAY);
        $calendarEnd = $today->copy()->endOfWeek(Carbon::SUNDAY);

        while ($weekStart->lessThanOrEqualTo($calendarEnd)) {
            $days = [];
            $monthLabel = null;

            for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
                $date = $weekStart->copy()->addDays($dayOffset);
                $dateString = $date->toDateString();
                $isInRange = $dateString >= $firstDay->toDateString()
                    && $dateString <= $today->toDateString();

                if ($isInRange && $date->day === 1) {
                    $monthLabel = $date->format('M');
                }

                $days[] = [
                    'date' => $date,
                    'label' => $date->format('F j, Y'),
                    'isInRange' => $isInRange,
                    'isActive' => $isInRange && isset($activeDateLookup[$dateString]),
                ];
            }

            $activityWeeks[] = [
                'monthLabel' => $monthLabel,
                'days' => $days,
            ];
            $weekStart->addWeek();
        }

        $playerCreatedAt = $player->created_at;
        $accountCreatedAt = $player->account?->created_at;
        $accountAgeCreatedAt = match (true) {
            $playerCreatedAt === null => $accountCreatedAt,
            $accountCreatedAt === null => $playerCreatedAt,
            $accountCreatedAt->lessThan($playerCreatedAt) => $accountCreatedAt,
            default => $playerCreatedAt,
        };

        $gameModeBreakdown = $this->profileStats->gameModeBreakdown($player);
        $favouriteGameMode = collect($gameModeBreakdown)
            ->filter(fn (array $gameMode): bool => $gameMode['seconds'] > 0)
            ->sortByDesc('seconds')
            ->first();
        $sessionCount = (int) $player->sessions;
        $deaths = (int) $player->deaths;
        $kills = (int) $player->player_kills + (int) $player->mob_kills;

        return view('front.pages.profile', [
            'player' => $player,
            'roles' => $player->account?->roles?->sortBy('name')->values() ?? collect(),
            'badges' => $player->account?->badges ?? collect(),
            'activityWeeks' => $activityWeeks,
            'activeDayCount' => $activeDates->count(),
            'accountAgeInDays' => $accountAgeCreatedAt?->diffInDays(now()),
            'accountAgeCreatedAt' => $accountAgeCreatedAt,
            'playTimeSeconds' => (int) $player->play_time,
            'playerStats' => [
                'sessions' => number_format((int) $player->sessions),
                'playTime' => number_format(intdiv((int) $player->play_time, 3600)).' hrs',
                'afkTime' => number_format(intdiv((int) $player->afk_time, 3600)).' hrs',
                'playerKills' => number_format((int) $player->player_kills),
                'mobKills' => number_format((int) $player->mob_kills),
                'deaths' => number_format((int) $player->deaths),
                'blocksPlaced' => number_format((int) $player->blocks_placed),
                'blocksDestroyed' => number_format((int) $player->blocks_destroyed),
                'blocksTravelled' => number_format((int) $player->blocks_travelled),
                'averageSession' => $sessionCount > 0
                    ? $this->formatDuration(intdiv((int) $player->play_time, $sessionCount))
                    : '—',
                'killDeathRatio' => number_format($kills / max(1, $deaths), 2),
                'favouriteGameMode' => $favouriteGameMode['label'] ?? '—',
            ],
            'gameModeBreakdown' => $gameModeBreakdown,
            'gameModeTotalSeconds' => array_sum(array_column($gameModeBreakdown, 'seconds')),
            'weekdayPlayTime' => $this->profileStats->weekdayPlayTime($player, $firstDay, $today),
            'worldPlayTime' => $this->profileStats->worldPlayTime($player),
        ]);
    }

    private function formatDuration(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        return match (true) {
            $hours > 0 => "{$hours}h {$minutes}m",
            $minutes > 0 => "{$minutes}m",
            default => "{$seconds}s",
        };
    }
}
