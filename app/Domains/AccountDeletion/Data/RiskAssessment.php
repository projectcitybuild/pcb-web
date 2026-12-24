<?php

namespace App\Domains\AccountDeletion\Data;

final class RiskAssessment
{
    /**
     * @param  list<array{label: string, points: int}>  $reasons
     */
    public function __construct(public readonly array $reasons) {}

    public function score(): int
    {
        return array_sum(array_column($this->reasons, 'points'));
    }

    public function level(): DeletionRiskLevel
    {
        return DeletionRiskLevel::fromScore($this->score());
    }
}
