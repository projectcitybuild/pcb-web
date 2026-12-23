<?php

namespace App\Domains\MinecraftEventBus\Data;

use App\Models\MinecraftConfig;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class MinecraftConfigApiData extends Data
{
    public function __construct(
        public ?int $id,
        /**
         * Staff edit the config as free-form JSON, so every key is optional.
         *
         * @var array{
         *     localization?: array{time_zone?: string, locale?: string},
         *     chat?: array{badge_icon?: string, staff_channel?: string},
         *     warps?: array{items_per_page?: int},
         *     integrations?: array{dynmap_warp_icon_name?: string, dynmap_spawn_icon_name?: string},
         *     announcements?: array{interval_in_mins?: int, messages?: list<string>},
         *     messages?: array{join?: string, leave?: string, first_time_join?: string, welcome?: string},
         *     motd?: string,
         *     tab?: array{header?: list<string>, footer?: list<string>, player?: string, player_column_length?: int},
         *     server_links?: array{website?: string, custom?: array<string, string>},
         *     hub?: array{world_id: string, x: float, y: float, z: float, yaw: float, pitch: float}|null,
         *     emojis?: array<string, string>,
         *     manage_base_url?: string,
         *     stat_collection_interval_seconds?: int,
         *     watchdog?: array{
         *         item_integrity?: array{
         *             invalid_potion_base_type?: array{enabled?: bool, severity?: string},
         *             invalid_potion_effect?: array{enabled?: bool, severity?: string},
         *             invalid_potion_material?: array{enabled?: bool, severity?: string},
         *             invalid_material?: array{enabled?: bool, severity?: string},
         *             invalid_durability?: array{enabled?: bool, severity?: string},
         *             invalid_attribute_modifier?: array{enabled?: bool, severity?: string},
         *             stack_size_out_of_range?: array{enabled?: bool, severity?: string},
         *             enchantment_level_out_of_range?: array{enabled?: bool, severity?: string},
         *             excessive_potion_effect?: array{enabled?: bool, severity?: string, max_amplifier?: int, max_duration_ticks?: int, max_custom_effects?: int, max_total_effects?: int|null},
         *             incompatible_potion_effects?: array{enabled?: bool, severity?: string, forbidden_pairs?: list<array{first?: string|null, second?: string|null}>}
         *         }
         *     }
         * }|null
         */
        public ?object $config, // @phpstan-ignore property.phpDocType (an object, so that an empty config is sent as {})
        public ?int $version,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $created_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $updated_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $deleted_at,
    ) {}

    public static function fromModel(?MinecraftConfig $config): self
    {
        return new self(
            id: $config?->id,
            config: $config?->config === null ? null : (object) $config->config,
            version: $config?->version,
            created_at: $config?->created_at,
            updated_at: $config?->updated_at,
            deleted_at: $config?->deleted_at,
        );
    }
}
