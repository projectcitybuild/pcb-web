<?php

namespace App\Http\Data\Admin\Manage\PassportClients;

use Spatie\LaravelData\Data;

final class AdminPassportClientEditPageData extends Data
{
    public function __construct(
        public AdminPassportClientData $client,
        public ?string $regenerated_client_secret,
    ) {}
}
