<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminOpElevationPageData extends Data
{
    /**
     * @param  array<string, mixed>  $commands
     */
    public function __construct(
        public AdminPlayerOpElevationData $elevation,
        #[LiteralTypeScriptType('AdminPaginator<App.Http.Data.AdminCommandExecutionData>')]
        public array $commands,
    ) {}
}
