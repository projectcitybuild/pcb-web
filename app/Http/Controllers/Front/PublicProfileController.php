<?php

namespace App\Http\Controllers\Front;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftPlayers\PlayerActivityCalendar;
use App\Domains\MinecraftPlayers\PlayerProfileSummary;
use App\Domains\MinecraftPlayers\Queries\PlayerProfileStatsQuery;
use App\Models\MinecraftPlayer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\View\View;

class PublicProfileController
{
    public function __construct(
        private readonly PlayerProfileStatsQuery $profileStats,
        private readonly PlayerActivityCalendar $activityCalendar,
        private readonly PlayerProfileSummary $profileSummary,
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
        $accountAgeCreatedAt = $this->profileSummary->accountAgeStart($player);
        $gameModeBreakdown = $this->profileStats->gameModeBreakdown($player);

        return view('front.pages.profile', [
            'player' => $player,
            'roles' => $player->account?->roles?->sortBy('name')->values() ?? collect(),
            'badges' => $player->account->badges ?? collect(),
            'activityWeeks' => $this->activityCalendar->weeks($firstDay, $today, $activeDates),
            'activeDayCount' => $activeDates->count(),
            'accountAgeInDays' => $accountAgeCreatedAt?->diffInDays(now()),
            'accountAgeCreatedAt' => $accountAgeCreatedAt,
            'playTimeSeconds' => (int) $player->play_time,
            'playerStats' => $this->profileSummary->stats($player, $gameModeBreakdown),
            'gameModeBreakdown' => $gameModeBreakdown,
            'gameModeTotalSeconds' => array_sum(array_column($gameModeBreakdown, 'seconds')),
            'weekdayPlayTime' => $this->profileStats->weekdayPlayTime($player, $firstDay, $today),
            'worldPlayTime' => $this->profileStats->worldPlayTime($player),
        ]);
    }
}
