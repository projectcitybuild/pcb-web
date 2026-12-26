<?php

namespace App\Http\Data\Admin\Analyze;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminNewPlayerFunnelPageData extends Data
{
    /**
     * @param  array{from: string, to: string}  $filters
     * @param  list<array{step: string, reached: int, players: int}>  $steps  `reached` also took every step before it, `players` is everybody who took the step
     */
    public function __construct(
        public array $filters,
        #[LiteralTypeScriptType("Array<{ step: 'joined' | 'returned' | 'linked_account' | 'applied_for_builder_rank' | 'set_home', reached: number, players: number }>")]
        public array $steps,
    ) {}
}
