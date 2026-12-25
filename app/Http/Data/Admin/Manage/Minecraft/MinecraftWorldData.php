<?php

namespace App\Http\Data\Admin\Manage\Minecraft;

use App\Models\MinecraftWorld;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class MinecraftWorldData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $uuid,

        #[WithTransformer(
            DateTimeInterfaceTransformer::class,
            format: 'Y-m-d\\TH:i:s.u\\Z',
            setTimeZone: 'UTC'
        )]
        public ?CarbonInterface $created_at,

        #[WithTransformer(
            DateTimeInterfaceTransformer::class,
            format: 'Y-m-d\\TH:i:s.u\\Z',
            setTimeZone: 'UTC'
        )]
        public ?CarbonInterface $updated_at,
    ) {}

    /**
     * Every world, for choosing one in a form.
     *
     * @return list<self>
     */
    public static function options(): array
    {
        return MinecraftWorld::query()
            ->orderBy('name')
            ->get()
            ->map(fn (MinecraftWorld $world): self => self::fromModel($world))
            ->all();
    }

    public static function fromModel(MinecraftWorld $world): self
    {
        return new self(
            id: $world->id,
            name: $world->name,
            uuid: $world->uuid,
            created_at: $world->created_at,
            updated_at: $world->updated_at,
        );
    }
}
