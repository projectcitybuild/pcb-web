<?php

namespace App\Domains\AccountDeletion\UseCases;

use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\AccountDeletion\Data\DeletionRiskLevel;
use App\Domains\AccountDeletion\Data\RiskAssessment;
use App\Domains\AccountDeletion\Exceptions\DeletionBlockedException;
use App\Domains\AccountDeletion\Notifications\AccountDeletionRequestedNotification;
use App\Domains\AccountDeletion\Services\AccountBilling;
use App\Domains\AccountDeletion\Services\AccountDeletionRiskScorer;
use App\Domains\AccountDeletion\Services\EmailHasher;
use App\Domains\AccountDeletion\Services\RevokeAccountCredentials;
use App\Domains\MinecraftPlayers\UseCases\ChangePlayerAccount;
use App\Domains\SecurityAlerts\Data\SecurityAlertData;
use App\Domains\SecurityAlerts\Data\SecurityAlertSeverity;
use App\Domains\SecurityAlerts\Services\SecurityAlertService;
use App\Models\Account;
use App\Models\AccountDeletion;
use App\Models\BanAppeal;
use App\Models\MinecraftPlayer;
use App\Models\PlayerReport;
use App\Models\StaffApplication;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Stripe\Exception\ApiErrorException;

/**
 * Locks an account and unlinks its players, so that it looks deleted. Its details are kept, encrypted, until it is
 * scrubbed, and staff can cancel until then.
 */
final class RequestAccountDeletion
{
    public const int GRACE_DAYS = 14;

    public function __construct(
        private readonly AccountBilling $billing,
        private readonly AccountDeletionRiskScorer $scorer,
        private readonly EmailHasher $emailHasher,
        private readonly ChangePlayerAccount $changePlayerAccount,
        private readonly RevokeAccountCredentials $revokeCredentials,
        private readonly ScrubAccount $scrubAccount,
        private readonly SecurityAlertService $securityAlerts,
        private readonly AuditEventRecorder $auditEventRecorder,
    ) {}

    /**
     * @param  Account|null  $staff  The staff member deleting the account, or null if its owner is
     * @param  bool  $scrubImmediately  Skips the grace period. Only staff may do this.
     *
     * @throws DeletionBlockedException if the owner still has billing to cancel
     * @throws ApiErrorException if Stripe cannot be reached, in which case nothing has changed
     */
    public function execute(Account $account, ?Account $staff = null, bool $scrubImmediately = false): void
    {
        if ($account->isDeleted()) {
            return;
        }

        if ($staff === null) {
            $blockers = $this->billing->blockers($account);
            if ($blockers !== []) {
                throw new DeletionBlockedException($blockers);
            }
        } else {
            $this->billing->cancelSubscriptions($account);
        }

        $playerIds = $this->scorer->playerIdsFor($account);
        $assessment = $this->scorer->assess($account, $playerIds);
        $email = $account->email;
        $scrubDueAt = $staff !== null && $scrubImmediately ? now() : now()->addDays(self::GRACE_DAYS);

        $deletion = DB::transaction(function () use ($account, $staff, $playerIds, $assessment, $scrubDueAt): ?AccountDeletion {
            $account = Account::whereKey($account->getKey())->lockForUpdate()->firstOrFail();

            if ($account->isDeleted()) {
                return null;
            }

            $deletion = AccountDeletion::create([
                'account_id' => $account->id,
                'requested_by_account_id' => $staff?->id,
                'risk_level' => $assessment->level(),
                'risk_score' => $assessment->score(),
                'risk_reasons' => $assessment->reasons,
                'player_ids' => $playerIds,
                'archive' => $this->snapshot($account),
                'email_hash' => $this->emailHasher->hash($account->email),
                'scrub_due_at' => $scrubDueAt,
            ]);

            $this->lock($account);

            return $deletion;
        });

        if ($deletion === null) {
            return;
        }

        // Staff deleting an account can already see its score.
        if ($staff === null && $assessment->level() === DeletionRiskLevel::HIGH) {
            $this->raiseAlert($account, $assessment, $playerIds);
        }

        if ($deletion->isCancellable()) {
            Notification::route('mail', $email)->notify(new AccountDeletionRequestedNotification($deletion->scrub_due_at));

            return;
        }

        try {
            $this->scrubAccount->execute($deletion);
        } catch (ApiErrorException $exception) {
            // The account is already locked, and the scheduled task tries the scrub again.
            report($exception);
        }
    }

    private function lock(Account $account): void
    {
        foreach ($account->minecraftAccount()->get() as $player) {
            $this->changePlayerAccount->execute($player, accountId: null);
        }

        $this->revokeCredentials->execute($account, $account->email);

        $account->forceFill([
            'email' => Account::DELETED_NAME,
            'username' => Account::DELETED_NAME,
            'remember_token' => null,
            'deleted_at' => now(),
        ]);
        // Quietly, so the removed values are not copied into a new audit.
        $account->saveQuietly();

        $this->auditEventRecorder->record(subject: $account, event: 'deletion-requested');
    }

    /**
     * Everything needed to cancel the deletion, or to look into the person while the archive is kept.
     *
     * @return array<string, mixed>
     */
    private function snapshot(Account $account): array
    {
        // An unverified address may belong to someone else, so records are only matched on a verified one.
        $verifiedEmail = $account->activated ? $account->email : null;

        return [
            'email' => $account->email,
            'username' => $account->username,
            'activated' => $account->activated,
            'created_at' => $account->created_at?->toIso8601String(),
            'last_login_at' => $account->last_login_at?->toIso8601String(),
            'last_login_ip' => $account->last_login_ip,
            'stripe_customer_id' => $account->stripe_id,
            'players' => $account->minecraftAccount()->get()->map(fn (MinecraftPlayer $player): array => [
                'id' => $player->getKey(),
                'uuid' => (string) $player->uuid,
                'alias' => $player->alias,
            ])->all(),
            'discord_account' => $account->discordAccount()->first()?->attributesToArray(),
            'external_accounts' => $account->externalAccounts()->get()->map->attributesToArray()->all(),
            'roles' => $account->roles()->pluck('name')->all(),
            'badges' => $account->badges()->pluck('display_name')->all(),
            'builder_rank_applications' => $account->builderRankApplications()->get()->map->attributesToArray()->all(),
            'staff_applications' => StaffApplication::where('account_id', $account->id)->get()->map->attributesToArray()->all(),
            'ban_appeals' => BanAppeal::where('account_id', $account->id)
                ->when($verifiedEmail, fn (Builder $query) => $query->orWhere('email', $verifiedEmail))
                ->get(['id', 'email'])
                ->toArray(),
            'player_reports' => PlayerReport::where('reporter_account_id', $account->id)
                ->when($verifiedEmail, fn (Builder $query) => $query->orWhere('reporter_email', $verifiedEmail))
                ->get(['id', 'reporter_name', 'reporter_contact', 'reporter_email'])
                ->toArray(),
        ];
    }

    /**
     * No email or IP address: alerts are kept longer than the archive, and are posted to Discord.
     *
     * @param  list<int>  $playerIds
     */
    private function raiseAlert(Account $account, RiskAssessment $assessment, array $playerIds): void
    {
        $player = MinecraftPlayer::whereKey($playerIds)->first();
        $reasons = implode(', ', array_column($assessment->reasons, 'label'));

        $this->securityAlerts->createOrGroup(new SecurityAlertData(
            eventId: (string) Str::uuid(),
            type: AccountDeletionRiskScorer::ALERT_TYPE,
            detector: 'web',
            severity: SecurityAlertSeverity::HIGH,
            occurredAt: CarbonImmutable::now(),
            playerUuid: $player === null ? null : (new MinecraftUUID((string) $player->uuid))->trimmed(),
            playerName: $player?->alias,
            title: 'High risk account asked to be deleted',
            description: "Account #{$account->id} asked to be deleted. Risk score {$assessment->score()}: {$reasons}.",
            deduplicationKey: AccountDeletionRiskScorer::ALERT_TYPE.':'.$account->id,
            evidence: [
                'account_id' => $account->id,
                'risk_score' => $assessment->score(),
                'risk_reasons' => $assessment->reasons,
            ],
        ));
    }
}
