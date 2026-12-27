<?php

namespace App\Domains\AccountDeletion\UseCases;

use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Domains\AccountDeletion\Exceptions\DeletionNotCancellableException;
use App\Domains\MinecraftPlayers\UseCases\ChangePlayerAccount;
use App\Models\Account;
use App\Models\AccountDeletion;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Facades\DB;

/**
 * Unlocks an account during the grace period. Cancelled subscriptions and signed out sessions are not restored.
 */
final class CancelAccountDeletion
{
    public function __construct(
        private readonly ChangePlayerAccount $changePlayerAccount,
        private readonly AuditEventRecorder $auditEventRecorder,
    ) {}

    /**
     * @throws DeletionNotCancellableException
     */
    public function execute(AccountDeletion $deletion): void
    {
        DB::transaction(function () use ($deletion): void {
            $deletion = AccountDeletion::whereKey($deletion->getKey())->lockForUpdate()->first();

            if ($deletion === null || ! $deletion->isCancellable()) {
                throw new DeletionNotCancellableException('This deletion can no longer be cancelled.');
            }

            $account = Account::whereKey($deletion->account_id)->lockForUpdate()->firstOrFail();
            $archive = $deletion->archive;

            if (Account::where('email', $archive['email'])->whereKeyNot($account->id)->exists()) {
                throw new DeletionNotCancellableException('Another account now uses this email address.');
            }

            $account->forceFill([
                'email' => $archive['email'],
                'username' => $this->availableUsername($archive['username']),
                'deleted_at' => null,
            ]);
            $account->saveQuietly();

            // Players that joined another account in the meantime stay there.
            MinecraftPlayer::whereKey(array_column($archive['players'], 'id'))
                ->whereNull('account_id')
                ->get()
                ->each(fn (MinecraftPlayer $player) => $this->changePlayerAccount->execute($player, $account->id));

            $this->auditEventRecorder->record(subject: $account, event: 'deletion-cancelled');
            $deletion->delete();
        });
    }

    private function availableUsername(?string $username): ?string
    {
        if ($username === null) {
            return null;
        }

        $candidate = $username;
        for ($suffix = 1; Account::where('username', $candidate)->exists(); $suffix++) {
            $candidate = $username.'_'.$suffix;
        }

        return $candidate;
    }
}
