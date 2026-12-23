<?php

namespace App\Domains\MinecraftEventBus\Data;

use App\Models\GameIPBan;
use Carbon\CarbonInterface;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * An IP ban as sent to the Minecraft servers. PCBridge generates its models from this schema, so its name and fields are a
 * contract: do not rename or remove them.
 */
#[SchemaName('GameIPBan')]
class GameIPBanApiData extends Data
{
    public function __construct(
        public int $id,
        public int $banner_player_id,
        public string $ip_address,
        public string $reason,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $created_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $updated_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $unbanned_at,
        public ?int $unbanner_player_id,
        public ?string $unban_type,
    ) {}

    public static function fromModel(GameIPBan $ban): self
    {
        return new self(
            id: $ban->id,
            banner_player_id: $ban->banner_player_id,
            ip_address: $ban->ip_address,
            reason: $ban->reason,
            created_at: $ban->created_at,
            updated_at: $ban->updated_at,
            unbanned_at: $ban->unbanned_at,
            unbanner_player_id: $ban->unbanner_player_id,
            unban_type: $ban->unban_type,
        );
    }
}
