<?php

namespace App\Domains\MinecraftStats;

use Illuminate\Support\Collection;

final class SharedRanking
{
    /**
     * The rank of each value. Equal values share a rank (e.g. 1, 2, 2, 4).
     *
     * @param  Collection<int, int>  $sortedValues  From first to last place
     * @return list<int>
     */
    public static function ranks(Collection $sortedValues): array
    {
        $ranks = [];
        $previousValue = null;

        foreach ($sortedValues->values() as $index => $value) {
            $ranks[] = $value === $previousValue ? $ranks[$index - 1] : $index + 1;
            $previousValue = $value;
        }

        return $ranks;
    }
}
