<?php

namespace App\Http\Data\Admin\Manage\Accounts;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminAccountDeletionArchivePageData extends Data
{
    /**
     * @param  array<string, mixed>  $archive
     */
    public function __construct(
        public int $account_id,
        #[LiteralTypeScriptType('Record<string, JsonValue>')]
        public array $archive,
    ) {}
}
