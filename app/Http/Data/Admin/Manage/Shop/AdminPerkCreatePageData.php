<?php

namespace App\Http\Data\Admin\Manage\Shop;

use Spatie\LaravelData\Data;

final class AdminPerkCreatePageData extends Data
{
    /**
     * @param  list<string>  $allowed_permission_nodes
     * @param  list<array{id: int, name: string}>  $cosmetics
     */
    public function __construct(
        public array $allowed_permission_nodes,
        public array $cosmetics,
    ) {}
}
