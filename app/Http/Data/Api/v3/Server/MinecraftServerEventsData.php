<?php

namespace App\Http\Data\Api\v3\Server;

use App\Models\MinecraftServerEvent;
use Dedoc\Scramble\Attributes\SchemaName;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

#[SchemaName('MinecraftServerEventsData')]
class MinecraftServerEventsData extends Data
{
    /**
     * @param  list<MinecraftServerEventData>  $events
     */
    public function __construct(
        public array $events,
    ) {}

    /**
     * @param  Collection<int, MinecraftServerEvent>  $events
     */
    public static function fromModels(Collection $events): self
    {
        return new self($events->map(fn (MinecraftServerEvent $event) => MinecraftServerEventData::fromModel($event))->values()->all());
    }

    /**
     * Laravel Data responds to a POST with 201 by default, but polling creates nothing.
     */
    protected function calculateResponseStatus(Request $request): int
    {
        return Response::HTTP_OK;
    }
}
