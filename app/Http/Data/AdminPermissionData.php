<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

class AdminPermissionData extends Data
{
    public function __construct(
        public string $name,
    ) {}
}
