<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminPerkEditPageData extends Data
{
    /**
     * @param  list<string>  $allowed_permission_nodes
     */
    public function __construct(
        public AdminPerkData $perk,
        public array $allowed_permission_nodes,
    ) {}
}
