<?php

namespace App\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Laravel\Passport\Client;
use Laravel\Passport\Scope;

/**
 * @property bool $is_trusted
 */
final class OAuthClient extends Client
{
    protected $attributes = [
        'is_trusted' => false,
    ];

    /**
     * Users approve access on every login, except to services that we run ourselves.
     *
     * @param  Scope[]  $scopes
     */
    public function skipsAuthorization(Authenticatable $user, array $scopes): bool
    {
        return $this->is_trusted;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_trusted' => 'boolean',
        ];
    }
}
