<?php

namespace App\Http\Data\Admin\Manage\PassportClients;

use Spatie\LaravelData\Data;

final class AdminPassportClientListPageData extends Data
{
    /**
     * @param  list<AdminPassportClientData>  $clients
     */
    public function __construct(
        public array $clients,
        public ?string $created_client_secret,
    ) {}
}
