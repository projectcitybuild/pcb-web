<?php

namespace App\Http\Controllers\Api\v3\Server;

use App\Domains\MinecraftEventBus\Services\ServerEventQueue;
use App\Http\Controllers\ApiController;
use App\Http\Data\Api\v3\Server\MinecraftServerEventsData;
use App\Http\Middleware\RequireServerToken;
use Illuminate\Http\Request;

final class MinecraftServerEventController extends ApiController
{
    /**
     * Removes the events that the server handled, then returns the events that wait for it, oldest first.
     * An event is returned again until the server acknowledges it, so the server must be able to handle it twice.
     */
    public function __invoke(Request $request, ServerEventQueue $events): MinecraftServerEventsData
    {
        $validated = $request->validate([
            'acknowledged_ids' => ['present', 'array', 'max:1000'],
            'acknowledged_ids.*' => ['integer'],
        ]);
        $serverId = (int) $request->attributes->get(RequireServerToken::SERVER_ID_ATTRIBUTE);

        $events->acknowledge($serverId, $validated['acknowledged_ids']);

        return MinecraftServerEventsData::fromModels($events->pending($serverId));
    }
}
