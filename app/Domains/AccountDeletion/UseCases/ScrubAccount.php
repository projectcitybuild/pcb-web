<?php

namespace App\Domains\AccountDeletion\UseCases;

use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Domains\AccountDeletion\Data\DeletionRiskLevel;
use App\Domains\AccountDeletion\Notifications\AccountDeletionCompletedNotification;
use App\Domains\AccountDeletion\Services\AccountDeletionRiskScorer;
use App\Domains\AccountDeletion\Services\RevokeAccountCredentials;
use App\Domains\Discord\UseCases\DisconnectDiscordAccount;
use App\Domains\Entitlements\UseCases\ChangeAccountRoles;
use App\Domains\MinecraftBuilderRankApplications\Data\ApplicationStatus;
use App\Domains\StaffApplications\Data\StaffApplicationStatus;
use App\Models\Account;
use App\Models\AccountBlock;
use App\Models\AccountDeletion;
use App\Models\AccountFriendRequest;
use App\Models\AccountFriendship;
use App\Models\Audit;
use App\Models\BanAppeal;
use App\Models\BuilderRankApplication;
use App\Models\PlayerReport;
use App\Models\StaffApplication;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\InvalidRequestException;
use Stripe\StripeClient;

/**
 * Removes the personal details from an account that was locked for deletion. The row is kept, because payments,
 * applications and other records point to it. This cannot be undone.
 */
final class ScrubAccount
{
    /** Audit values that identify the person, or in which they can write about themselves */
    private const array PERSONAL_AUDIT_KEYS = [
        'email',
        'username',
        'discord_user_id',
        'discord_username',
        'minecraft_alias',
        'additional_notes',
    ];

    public function __construct(
        private readonly StripeClient $stripeClient,
        private readonly AccountDeletionRiskScorer $scorer,
        private readonly RevokeAccountCredentials $revokeCredentials,
        private readonly ChangeAccountRoles $changeAccountRoles,
        private readonly DisconnectDiscordAccount $disconnectDiscordAccount,
        private readonly AuditEventRecorder $auditEventRecorder,
    ) {}

    /**
     * @throws ApiErrorException if Stripe cannot be told to delete the customer, in which case nothing has changed
     */
    public function execute(AccountDeletion $deletion): void
    {
        if ($deletion->scrubbed_at !== null) {
            return;
        }

        // First, so that a failure cannot leave a scrubbed account that is still being charged.
        $this->deleteStripeCustomer($deletion->account);

        $email = DB::transaction(function () use ($deletion): ?string {
            $deletion = AccountDeletion::whereKey($deletion->getKey())->lockForUpdate()->first();

            if ($deletion === null || $deletion->scrubbed_at !== null) {
                return null;
            }

            $account = Account::whereKey($deletion->account_id)->lockForUpdate()->firstOrFail();
            $email = $deletion->archive['email'];
            $isVerified = $deletion->archive['activated'];

            $this->disconnectDiscordAccount->execute($account);
            $account->externalAccounts()->delete();

            $this->changeAccountRoles->replace($account, []);
            $account->badges()->detach();

            $this->removeSocialLinks($account);
            $this->revokeCredentials->execute($account, $email);
            $this->closePendingApplications($account);
            // Appeals sent while signed out can no longer be found once their email address is removed.
            $banAppealIds = $this->banAppeals($account, $isVerified ? $email : null)->pluck('id')->all();
            $this->scrubSubmissions($account, $isVerified ? $email : null);
            // Scored again, as something may have come up during the grace period.
            $this->recordRetention($deletion, $account, $isVerified);
            $this->scrubAccount($account);

            $this->auditEventRecorder->record(subject: $account, event: 'deleted');
            // Last, so that it also covers the audits written above.
            $this->scrubAudits($account, $banAppealIds);

            return $email;
        });

        // The account no longer has the address, so this is the last chance to use it.
        if ($email !== null) {
            Notification::route('mail', $email)->notify(new AccountDeletionCompletedNotification);
        }
    }

    /**
     * Sets how long the archive and email hash are kept, using the higher of the two risk scores.
     */
    private function recordRetention(AccountDeletion $deletion, Account $account, bool $isVerified): void
    {
        $assessment = $this->scorer->assess($account, $deletion->player_ids ?? []);
        if ($assessment->score() > $deletion->risk_score) {
            $deletion->risk_score = $assessment->score();
            $deletion->risk_reasons = $assessment->reasons;
        }

        $level = DeletionRiskLevel::fromScore($deletion->risk_score);
        $now = now();

        $deletion->fill([
            'risk_level' => $level,
            'scrubbed_at' => $now,
            'archive_expires_at' => $level->archiveExpiresAt($now),
            'hash_expires_at' => $level->hashExpiresAt($now),
            // An unverified address proves nothing about a later account that uses it.
            'email_hash' => $isVerified ? $deletion->email_hash : null,
        ])->save();
    }

    /**
     * Deleting the customer also cancels its subscriptions and removes its saved payment methods.
     */
    private function deleteStripeCustomer(Account $account): void
    {
        if ($account->stripe_id === null) {
            return;
        }

        try {
            $this->stripeClient->customers->delete($account->stripe_id);
        } catch (InvalidRequestException $exception) {
            if ($exception->getStripeCode() !== 'resource_missing') {
                throw $exception;
            }
        }
    }

    private function removeSocialLinks(Account $account): void
    {
        AccountFriendship::where('account_id', $account->id)
            ->orWhere('friend_account_id', $account->id)
            ->delete();
        AccountFriendRequest::where('sender_account_id', $account->id)
            ->orWhere('recipient_account_id', $account->id)
            ->delete();
        AccountBlock::where('blocker_account_id', $account->id)
            ->orWhere('blocked_account_id', $account->id)
            ->delete();
    }

    /**
     * Nobody is left to receive the outcome, and approving one would give the account a role again.
     */
    private function closePendingApplications(Account $account): void
    {
        $reason = 'The account was deleted';

        $account->builderRankApplications()->pending()->get()->each(
            fn (BuilderRankApplication $application) => $application->update([
                'status' => ApplicationStatus::DENIED,
                'denied_reason' => $reason,
                'closed_at' => now(),
            ]),
        );
        StaffApplication::where('account_id', $account->id)->pending()->get()->each(
            fn (StaffApplication $application) => $application->update([
                'status' => StaffApplicationStatus::DENIED,
                'denied_reason' => $reason,
                'closed_at' => now(),
            ]),
        );
    }

    /**
     * Removes personal details from what the person sent in. Ban appeals and reports sent while signed out are
     * matched by email address.
     */
    private function scrubSubmissions(Account $account, ?string $verifiedEmail): void
    {
        $account->builderRankApplications()->update([
            'minecraft_alias' => Account::DELETED_NAME,
            'additional_notes' => null,
        ]);

        StaffApplication::where('account_id', $account->id)->update([
            'minecraft_alias' => Account::DELETED_NAME,
            'discord_username' => Account::DELETED_NAME,
            'real_name' => Account::DELETED_NAME,
            'age' => 0,
            'pronouns' => Account::DELETED_NAME,
            'services_used' => json_encode([]),
            'country' => Account::DELETED_NAME,
            'timezone' => Account::DELETED_NAME,
            'ban_explanation' => null,
            'recommended_by' => Account::DELETED_NAME,
            'motivation' => Account::DELETED_NAME,
            'additional_information' => Account::DELETED_NAME,
            'other_server_positions' => Account::DELETED_NAME,
        ]);

        $this->banAppeals($account, $verifiedEmail)
            ->update(['email' => Account::DELETED_NAME]);

        PlayerReport::where('reporter_account_id', $account->id)
            ->when($verifiedEmail, fn (Builder $query) => $query->orWhere('reporter_email', $verifiedEmail))
            ->update([
                'reporter_name' => Account::DELETED_NAME,
                'reporter_contact' => Account::DELETED_NAME,
                'reporter_email' => null,
            ]);
    }

    /**
     * @return Builder<BanAppeal>
     */
    private function banAppeals(Account $account, ?string $verifiedEmail): Builder
    {
        return BanAppeal::where('account_id', $account->id)
            ->when($verifiedEmail, fn (Builder $query) => $query->orWhere('email', $verifiedEmail));
    }

    private function scrubAccount(Account $account): void
    {
        $account->forceFill([
            'email' => Account::DELETED_NAME,
            'username' => Account::DELETED_NAME,
            'password' => Hash::make(Str::random(64)),
            'remember_token' => null,
            'last_login_ip' => null,
            'last_login_at' => null,
            'activated' => false,
            'stripe_id' => null,
            'pm_type' => null,
            'pm_last_four' => null,
            'trial_ends_at' => null,
        ]);
        $account->resetTotp();
        // Quietly, so the removed values are not copied into a new audit.
        $account->saveQuietly();
    }

    /**
     * Keeps the history of what changed, without who the person was or where they connected from.
     *
     * @param  list<int>  $banAppealIds
     */
    private function scrubAudits(Account $account, array $banAppealIds): void
    {
        $subjects = [
            $account->getMorphClass() => [$account->id],
            (new BanAppeal)->getMorphClass() => $banAppealIds,
            (new BuilderRankApplication)->getMorphClass() => $account->builderRankApplications()->pluck('id'),
            (new StaffApplication)->getMorphClass() => StaffApplication::where('account_id', $account->id)->pluck('id'),
        ];

        foreach ($subjects as $type => $ids) {
            Audit::where('auditable_type', $type)
                ->whereIn('auditable_id', $ids)
                ->eachById(function (Audit $audit) use ($account): void {
                    $audit->old_values = $this->redactValues($audit->old_values ?? []);
                    $audit->new_values = $this->redactValues($audit->new_values ?? []);
                    // Staff who changed the account keep their own connection details.
                    if ($audit->user_id === null || $this->isOwnAudit($audit, $account)) {
                        $audit->url = null;
                        $audit->ip_address = null;
                        $audit->user_agent = null;
                    }
                    $audit->save();
                });
        }

        Audit::where('user_type', $account->getMorphClass())
            ->where('user_id', $account->id)
            ->update(['url' => null, 'ip_address' => null, 'user_agent' => null]);
    }

    private function isOwnAudit(Audit $audit, Account $account): bool
    {
        return $audit->user_type === $account->getMorphClass() && (int) $audit->user_id === $account->id;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function redactValues(array $values): array
    {
        foreach (self::PERSONAL_AUDIT_KEYS as $key) {
            if (isset($values[$key])) {
                $values[$key] = Account::DELETED_NAME;
            }
        }

        return $values;
    }
}
