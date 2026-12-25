<?php

namespace App\Http\Data\Admin\Manage\Servers;

use Spatie\LaravelData\Data;

final class AdminServerTokenEditPageData extends Data
{
    /**
     * @param  list<array{id: int, name: string}>  $servers
     */
    public function __construct(
        public AdminServerTokenData $token,
        public array $servers,
    ) {}
}
