<?php

namespace App\Core\Data;

use Carbon\CarbonImmutable;

/**
 * A range of whole UTC days. Both the first and the last day are included.
 */
final readonly class DayRange
{
    public function __construct(
        public CarbonImmutable $firstDay,
        public CarbonImmutable $lastDay,
        private ?CarbonImmutable $cutOffAt = null,
    ) {}

    /**
     * @param  string|null  $from  As `Y-m-d`. Defaults to the start of a range with the default length
     * @param  string|null  $to  As `Y-m-d`. Defaults to today
     */
    public static function fromDates(?string $from, ?string $to, int $defaultDays): self
    {
        $firstDay = $from === null ? null : CarbonImmutable::parse($from, 'UTC');
        $today = CarbonImmutable::today('UTC');
        $lastDay = $to === null ? $today->max($firstDay ?? $today) : CarbonImmutable::parse($to, 'UTC');

        return new self($firstDay ?? $lastDay->subDays($defaultDays - 1), $lastDay);
    }

    public function startsAt(): CarbonImmutable
    {
        return $this->firstDay->startOfDay();
    }

    /**
     * The first moment after the range. A range that includes today stops now, so that it is only compared with the
     * same part of the previous period.
     */
    public function endsAt(): CarbonImmutable
    {
        return $this->cutOffAt ?? $this->lastDay->addDay()->startOfDay()
            ->min(CarbonImmutable::now('UTC')->addSecond())
            ->max($this->startsAt());
    }

    /**
     * The same number of days directly before this range. If this range stops now, the last day of the previous one
     * stops at the same time of day.
     */
    public function previous(): self
    {
        return new self(
            $this->firstDay->subDays($this->days()),
            $this->lastDay->subDays($this->days()),
            $this->endsAt()->subDays($this->days()),
        );
    }

    public function days(): int
    {
        return (int) $this->firstDay->startOfDay()->diffInDays($this->lastDay->startOfDay()) + 1;
    }
}
