<?php

namespace App\Http\Data\Admin\Manage\Accounts;

use Spatie\LaravelData\Data;

final class AdminAccountDeletionArchivePageData extends Data
{
    /**
     * @param  array<string, mixed>  $archive
     */
    public function __construct(
        public int $account_id,
        public array $archive,
    ) {}
}
