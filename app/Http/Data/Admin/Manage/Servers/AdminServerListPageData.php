<?php

namespace App\Http\Data\Admin\Manage\Servers;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminServerListPageData extends Data
{
    /**
     * @param  list<AdminServerData>  $servers
     */
    public function __construct(
        public ?string $sort,
        #[LiteralTypeScriptType("'asc' | 'desc' | null")]
        public ?string $direction,
        public array $servers,
    ) {}
}
