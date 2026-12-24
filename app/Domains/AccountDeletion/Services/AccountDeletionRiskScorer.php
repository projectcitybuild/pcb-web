<?php

namespace App\Domains\AccountDeletion\Services;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\Payment\Data\PaymentReversalReason;
use App\Domains\AccountDeletion\Data\RiskAssessment;
use App\Domains\MinecraftBans\Data\UnbanType;
use App\Domains\SecurityAlerts\Data\SecurityAlertStatus;
use App\Models\Account;
use App\Models\Audit;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use App\Models\Payment;
use App\Models\PlayerReport;
use App\Models\PlayerWarning;
use App\Models\SecurityAlert;
use Illuminate\Database\Eloquent\Builder;

final class AccountDeletionRiskScorer
{
    /** The type of the alert raised by a deletion, which must not count against the same account */
    public const string ALERT_TYPE = 'account_deletion.high_risk';

    /**
     * The players linked now, and those unlinked earlier, so that unlinking first does not avoid the score.
     *
     * @return list<int>
     */
    public function playerIdsFor(Account $account): array
    {
        $unlinked = Audit::where('auditable_type', (new MinecraftPlayer)->getMorphClass())
            ->where('old_values->account_id', $account->id)
            ->pluck('auditable_id');

        return $account->minecraftAccount()->pluck('id')
            ->merge($unlinked)
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $playerIds
     */
    public function assess(Account $account, array $playerIds): RiskAssessment
    {
        $players = MinecraftPlayer::whereKey($playerIds)->get();

        $reasons = [
            $this->banReason($playerIds),
            $this->disputeReason($account),
            $this->securityAlertReason($players->pluck('uuid')->all()),
            $this->reportReason($players->pluck('alias')->filter()->values()->all()),
            ...$this->warningReasons($playerIds),
        ];

        return new RiskAssessment(array_values(array_filter($reasons)));
    }

    /**
     * @param  list<int>  $playerIds
     * @return array{label: string, points: int}|null
     */
    private function banReason(array $playerIds): ?array
    {
        $bans = GamePlayerBan::whereIn('banned_player_id', $playerIds)
            ->where(fn (Builder $query) => $query
                ->whereNull('unban_type')
                ->orWhere('unban_type', '!=', UnbanType::APPEALED->value));

        $isRecent = (clone $bans)
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query->active())
                ->orWhere('created_at', '>=', now()->subMonthsNoOverflow(12)))
            ->exists();

        if ($isRecent) {
            return ['label' => 'Active ban, or banned in the last 12 months', 'points' => 50];
        }

        return $bans->exists() ? ['label' => 'Banned more than 12 months ago', 'points' => 30] : null;
    }

    /** @return array{label: string, points: int}|null */
    private function disputeReason(Account $account): ?array
    {
        $hasDispute = Payment::where('account_id', $account->id)
            ->where('reversal_reason', PaymentReversalReason::DISPUTED->value)
            ->exists();

        return $hasDispute ? ['label' => 'Disputed payment', 'points' => 50] : null;
    }

    /**
     * @param  list<mixed>  $uuids
     * @return array{label: string, points: int}|null
     */
    private function securityAlertReason(array $uuids): ?array
    {
        $trimmed = array_map(
            fn (mixed $uuid): string => (new MinecraftUUID((string) $uuid))->trimmed(),
            $uuids,
        );

        $hasAlert = SecurityAlert::whereIn('player_uuid', $trimmed)
            ->whereIn('status', [SecurityAlertStatus::OPEN->value, SecurityAlertStatus::INVESTIGATING->value])
            ->where('type', '!=', self::ALERT_TYPE)
            ->exists();

        return $hasAlert ? ['label' => 'Open security alert', 'points' => 50] : null;
    }

    /**
     * @param  list<string>  $aliases
     * @return array{label: string, points: int}|null
     */
    private function reportReason(array $aliases): ?array
    {
        $hasReport = PlayerReport::query()->open()->whereIn('reported_player_name', $aliases)->exists();

        return $hasReport ? ['label' => 'Open player report', 'points' => 30] : null;
    }

    /**
     * @param  list<int>  $playerIds
     * @return list<array{label: string, points: int}>
     */
    private function warningReasons(array $playerIds): array
    {
        $count = PlayerWarning::whereIn('warned_player_id', $playerIds)
            ->where('created_at', '>=', now()->subMonthsNoOverflow(12))
            ->count();

        return $count === 0
            ? []
            : [['label' => "Warnings in the last 12 months: $count", 'points' => 15 * $count]];
    }
}
