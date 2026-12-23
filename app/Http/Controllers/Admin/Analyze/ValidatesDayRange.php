<?php

namespace App\Http\Controllers\Admin\Analyze;

use App\Core\Data\DayRange;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait ValidatesDayRange
{
    private const DEFAULT_RANGE_DAYS = 30;
    private const MAX_RANGE_DAYS = 366;

    /**
     * @return array<string, list<mixed>>
     */
    private function dayRangeRules(Request $request): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function dayRange(array $validated): DayRange
    {
        $range = DayRange::fromDates($validated['from'] ?? null, $validated['to'] ?? null, self::DEFAULT_RANGE_DAYS);

        if ($range->days() > self::MAX_RANGE_DAYS) {
            throw ValidationException::withMessages([
                'from' => 'The date range cannot be longer than '.self::MAX_RANGE_DAYS.' days.',
            ]);
        }

        return $range;
    }
}
