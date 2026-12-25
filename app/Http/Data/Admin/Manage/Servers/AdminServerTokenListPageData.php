<?php

namespace App\Http\Data\Admin\Manage\Servers;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminServerTokenListPageData extends Data
{
    /**
     * @param  list<AdminServerTokenData>  $tokens
     */
    public function __construct(
        public ?string $sort,
        #[LiteralTypeScriptType("'asc' | 'desc' | null")]
        public ?string $direction,
        public array $tokens,
        public ?string $revealed_token,
    ) {}
}
