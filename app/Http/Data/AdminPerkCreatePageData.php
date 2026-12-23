<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminPerkCreatePageData extends Data
{
    /**
     * @param  list<string>  $allowed_permission_nodes
     */
    public function __construct(
        public array $allowed_permission_nodes,
    ) {}
}
