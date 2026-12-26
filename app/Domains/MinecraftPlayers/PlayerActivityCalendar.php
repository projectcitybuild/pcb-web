<?php

namespace App\Domains\MinecraftPlayers;

use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Lays active dates out as Monday-to-Sunday weeks, padded to whole weeks on both ends.
 */
final class PlayerActivityCalendar
{
    /**
     * @param  Collection<int, string>  $activeDates  Dates formatted as Y-m-d.
     * @return list<array{monthLabel: string|null, days: list<array{date: Carbon, label: string, isInRange: bool, isActive: bool}>}>
     */
    public function weeks(Carbon $firstDay, Carbon $lastDay, Collection $activeDates): array
    {
        $activeDateLookup = array_fill_keys($activeDates->all(), true);
        $weeks = [];
        $weekStart = $firstDay->copy()->startOfWeek(Carbon::MONDAY);
        $calendarEnd = $lastDay->copy()->endOfWeek(Carbon::SUNDAY);

        while ($weekStart->lessThanOrEqualTo($calendarEnd)) {
            $days = [];
            $monthLabel = null;

            for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
                $date = $weekStart->copy()->addDays($dayOffset);
                $dateString = $date->toDateString();
                $isInRange = $dateString >= $firstDay->toDateString()
                    && $dateString <= $lastDay->toDateString();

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

            $weeks[] = [
                'monthLabel' => $monthLabel,
                'days' => $days,
            ];
            $weekStart->addWeek();
        }

        return $weeks;
    }
}
