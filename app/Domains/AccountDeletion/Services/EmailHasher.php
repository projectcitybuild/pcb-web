<?php

namespace App\Domains\AccountDeletion\Services;

use App\Models\AccountDeletion;
use Illuminate\Support\Str;

final class EmailHasher
{
    public function hash(string $email): string
    {
        return hash_hmac('sha256', Str::lower(trim($email)), (string) config('account_deletion.hash_key'));
    }

    /**
     * Whether an account awaiting deletion still needs this address, in case the deletion is cancelled.
     */
    public function isAwaitingDeletion(string $email): bool
    {
        return AccountDeletion::where('email_hash', $this->hash($email))
            ->whereNull('scrubbed_at')
            ->exists();
    }
}
