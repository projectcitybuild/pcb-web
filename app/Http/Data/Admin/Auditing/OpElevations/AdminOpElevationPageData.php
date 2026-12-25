<?php

namespace App\Http\Data\Admin\Auditing\OpElevations;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminOpElevationPageData extends Data
{
    /**
     * @param  array<string, mixed>  $commands
     */
    public function __construct(
        public AdminPlayerOpElevationData $elevation,
        #[LiteralTypeScriptType('AdminPaginator<App.Http.Data.Admin.Auditing.CommandExecutions.AdminCommandExecutionData>')]
        public array $commands,
    ) {}
}
