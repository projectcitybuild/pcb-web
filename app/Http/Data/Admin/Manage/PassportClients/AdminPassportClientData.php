<?php

namespace App\Http\Data\Admin\Manage\PassportClients;

use App\Models\OAuthClient;
use Spatie\LaravelData\Data;

final class AdminPassportClientData extends Data
{
    /**
     * @param  list<string>  $grant_types
     * @param  list<string>  $redirect_uris
     */
    public function __construct(
        public int $id,
        public string $name,
        public array $grant_types,
        public array $redirect_uris,
        public bool $confidential,
        public bool $revoked,
        public bool $is_trusted,
    ) {}

    public static function fromModel(OAuthClient $client): self
    {
        return new self(
            id: (int) $client->getKey(),
            name: $client->name,
            grant_types: array_values($client->grant_types),
            redirect_uris: array_values($client->redirect_uris),
            confidential: $client->confidential(),
            revoked: $client->revoked,
            is_trusted: $client->is_trusted,
        );
    }
}
