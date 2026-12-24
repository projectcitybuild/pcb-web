<?php

namespace App\Domains\AccountDeletion\Data;

use Carbon\CarbonInterface;

/**
 * Determines how long the encrypted records of a deleted account are kept.
 */
enum DeletionRiskLevel: string
{
    public const int HIGH_SCORE = 50;

    case LOW = 'low';
    case HIGH = 'high';

    public static function fromScore(int $score): self
    {
        return $score >= self::HIGH_SCORE
            ? self::HIGH
            : self::LOW;
    }

    public function archiveExpiresAt(CarbonInterface $scrubbedAt): CarbonInterface
    {
        return match ($this) {
            self::LOW => $scrubbedAt->copy()->addWeeks(3),
            self::HIGH => $scrubbedAt->copy()->addMonthsNoOverflow(3),
        };
    }

    public function hashExpiresAt(CarbonInterface $scrubbedAt): CarbonInterface
    {
        return match ($this) {
            self::LOW => $scrubbedAt->copy()->addMonthsNoOverflow(12),
            self::HIGH => $scrubbedAt->copy()->addMonthsNoOverflow(24),
        };
    }

    public function archivePeriod(): string
    {
        return match ($this) {
            self::LOW => '3 weeks',
            self::HIGH => '3 months',
        };
    }

    public function hashPeriod(): string
    {
        return match ($this) {
            self::LOW => '12 months',
            self::HIGH => '2 years',
        };
    }
}
