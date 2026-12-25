<?php

namespace App\Http\Data\Api\v3\Server\Connection;

use App\Models\Account;
use Carbon\CarbonInterface;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * An account as sent to the Minecraft servers. PCBridge generates its models from this schema, so its name and fields are a
 * contract: do not rename or remove them. The email address is left out because the game servers have no use for it.
 */
#[SchemaName('Account')]
class AccountApiData extends Data
{
    public function __construct(
        public int $id,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $last_login_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $created_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $updated_at,
        public ?string $username,
        public bool $activated,
        public bool $is_totp_enabled,
        public bool $terms_accepted,
    ) {}

    public static function fromModel(Account $account): self
    {
        return new self(
            id: $account->id,
            last_login_at: $account->last_login_at,
            created_at: $account->created_at,
            updated_at: $account->updated_at,
            username: $account->username,
            activated: $account->activated,
            is_totp_enabled: $account->is_totp_enabled,
            terms_accepted: $account->terms_accepted,
        );
    }
}
