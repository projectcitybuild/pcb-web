<?php

namespace App\Console\Commands;

use App\Domains\AccountDeletion\UseCases\ScrubAccount;
use App\Models\AccountDeletion;
use Illuminate\Console\Command;
use Throwable;

final class ProcessAccountDeletions extends Command
{
    protected $signature = 'account-deletions:process';
    protected $description = 'Scrub accounts whose grace period has ended, and erase records that have expired';

    public function handle(ScrubAccount $scrubAccount): int
    {
        $failures = 0;

        AccountDeletion::whereNull('scrubbed_at')
            ->where('scrub_due_at', '<=', now())
            ->eachById(function (AccountDeletion $deletion) use ($scrubAccount, &$failures): void {
                try {
                    $scrubAccount->execute($deletion);
                } catch (Throwable $exception) {
                    // Left due, so the next run tries again without holding up the others.
                    report($exception);
                    $failures++;
                }
            });

        // The link to the account goes with the archive, leaving only the hash and why it was risky.
        AccountDeletion::whereNotNull('archive')
            ->where('archive_expires_at', '<=', now())
            ->update([
                'archive' => null,
                'account_id' => null,
                'player_ids' => null,
                'requested_by_account_id' => null,
            ]);

        AccountDeletion::where('hash_expires_at', '<=', now())->delete();

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }
}
