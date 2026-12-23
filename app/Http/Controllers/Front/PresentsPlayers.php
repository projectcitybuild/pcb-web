<?php

namespace App\Http\Controllers\Front;

use App\Http\Routes\RoutesWebFront;
use App\Models\MinecraftPlayer;

trait PresentsPlayers
{
    /**
     * @return array{name: string, uuid: string|null, avatar_url: string|null, profile_url: string|null}
     */
    private function presentPlayer(?MinecraftPlayer $player): array
    {
        $uuid = $player?->uuid;

        return [
            'name' => $player?->alias ?? 'Unknown player',
            'uuid' => $uuid,
            'avatar_url' => $uuid === null ? null : "https://minotar.net/helm/{$uuid}/64",
            'profile_url' => $uuid === null ? null : route(RoutesWebFront::FRONT_PROFILE_SHOW, $uuid),
        ];
    }
}
