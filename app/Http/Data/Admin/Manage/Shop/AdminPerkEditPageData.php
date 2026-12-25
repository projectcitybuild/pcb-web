<?php

namespace App\Http\Data\Admin\Manage\Shop;

use Spatie\LaravelData\Data;

final class AdminPerkEditPageData extends Data
{
    /**
     * @param  list<string>  $allowed_permission_nodes
     * @param  list<array{id: int, name: string}>  $cosmetics
     */
    public function __construct(
        public AdminPerkData $perk,
        public array $allowed_permission_nodes,
        public array $cosmetics,
    ) {}
}
