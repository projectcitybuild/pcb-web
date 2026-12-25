<?php

namespace App\Http\Data\Admin\Manage\Warnings;

use Spatie\LaravelData\Data;

final class AdminWarningEditPageData extends Data
{
    public function __construct(
        public AdminPlayerWarningData $warning,
    ) {}
}
