<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminWarningEditPageData extends Data
{
    public function __construct(
        public AdminPlayerWarningData $warning,
    ) {}
}
