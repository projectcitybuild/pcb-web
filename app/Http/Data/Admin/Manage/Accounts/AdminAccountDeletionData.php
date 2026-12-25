<?php

namespace App\Http\Data\Admin\Manage\Accounts;

use App\Domains\AccountDeletion\Data\DeletionRiskLevel;
use App\Domains\AccountDeletion\Services\AccountBilling;
use App\Domains\AccountDeletion\Services\AccountDeletionRiskScorer;
use App\Domains\AccountDeletion\Services\EmailHasher;
use App\Domains\AccountDeletion\UseCases\RequestAccountDeletion;
use App\Models\Account;
use App\Models\AccountDeletion;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;
use Stripe\Exception\ApiErrorException;

final class AdminAccountDeletionData extends Data
{
    /**
     * @param  string  $status  One of none, pending, scrubbed or expired
     * @param  list<string>  $reasons
     * @param  list<string>  $outcomes
     */
    public function __construct(
        public string $status,
        public ?string $risk_level,
        public ?int $risk_score,
        public array $reasons,
        public array $outcomes,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $scrub_due_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $archive_expires_at,
        public bool $can_cancel,
        public bool $has_archive,
        public ?string $email_match,
        public ?string $subscription_warning,
    ) {}

    /**
     * What staff see about deleting an account: its score and what follows from it, or where its deletion is up to.
     */
    public static function forAccount(Account $account): self
    {
        if (! $account->isDeleted()) {
            return self::preview($account);
        }

        $deletion = $account->deletion;

        // The record is unlinked from the account once its archive expires.
        if ($deletion === null) {
            return self::summary(status: 'expired', outcomes: ['The archive has been erased.']);
        }

        return self::existing($deletion);
    }

    private static function preview(Account $account): self
    {
        $scorer = app(AccountDeletionRiskScorer::class);
        $assessment = $scorer->assess($account, $scorer->playerIdsFor($account));
        $level = $assessment->level();
        $graceDays = RequestAccountDeletion::GRACE_DAYS;

        return self::summary(
            status: 'none',
            level: $level,
            score: $assessment->score(),
            reasons: $assessment->reasons,
            outcomes: [
                'The account is locked and its players are unlinked straight away.',
                "Details are scrubbed after $graceDays days, unless you choose to scrub immediately. Until then, the deletion can be cancelled.",
                "An encrypted copy of the details is kept for {$level->archivePeriod()} after the scrub.",
                $account->activated
                    ? "A hash of the email address is kept for {$level->hashPeriod()} after the scrub."
                    : 'No email hash is kept after the scrub, as the address was never verified.',
            ],
            emailMatch: self::emailMatch($account),
            subscriptionWarning: self::subscriptionWarning($account),
        );
    }

    private static function existing(AccountDeletion $deletion): self
    {
        $level = $deletion->risk_level;
        $isScrubbed = $deletion->scrubbed_at !== null;

        return self::summary(
            status: $isScrubbed ? 'scrubbed' : 'pending',
            level: $level,
            score: $deletion->risk_score,
            reasons: $deletion->risk_reasons,
            outcomes: $isScrubbed
                ? ["The encrypted copy of the details is kept for {$level->archivePeriod()} after the scrub."]
                : ["After the scrub, an encrypted copy of the details is kept for {$level->archivePeriod()}."],
            deletion: $deletion,
        );
    }

    /**
     * The page still has to load when Stripe cannot be reached.
     */
    private static function subscriptionWarning(Account $account): ?string
    {
        try {
            return app(AccountBilling::class)->deletionWarning($account);
        } catch (ApiErrorException $exception) {
            report($exception);

            return 'We could not check for subscriptions. Any active one is cancelled without a refund, and paid time on a cancelled one is lost at the scrub.';
        }
    }

    /**
     * Only a verified address is compared, as anyone can type any address when registering.
     */
    private static function emailMatch(Account $account): ?string
    {
        if (! $account->activated) {
            return null;
        }

        $match = AccountDeletion::where('email_hash', app(EmailHasher::class)->hash($account->email))
            ->whereNotNull('scrubbed_at')
            ->latest('scrubbed_at')
            ->first();

        if ($match === null) {
            return null;
        }

        $reasons = implode(', ', array_column($match->risk_reasons, 'label'));

        return "This email address belonged to a deleted account ({$match->risk_level->value} risk)"
            .($reasons === '' ? '.' : ": $reasons.");
    }

    /**
     * @param  list<array{label: string, points: int}>  $reasons
     * @param  list<string>  $outcomes
     * @param  'none'|'pending'|'scrubbed'|'expired'  $status
     */
    private static function summary(
        string $status,
        array $outcomes,
        ?DeletionRiskLevel $level = null,
        ?int $score = null,
        array $reasons = [],
        ?AccountDeletion $deletion = null,
        ?string $emailMatch = null,
        ?string $subscriptionWarning = null,
    ): self {
        return new self(
            status: $status,
            risk_level: $level?->value,
            risk_score: $score,
            reasons: array_map(fn (array $reason): string => "{$reason['label']} (+{$reason['points']})", $reasons),
            outcomes: $outcomes,
            scrub_due_at: $deletion?->scrub_due_at,
            archive_expires_at: $deletion?->archive_expires_at,
            can_cancel: $deletion?->isCancellable() ?? false,
            has_archive: $deletion?->archive !== null,
            email_match: $emailMatch,
            subscription_warning: $subscriptionWarning,
        );
    }
}
