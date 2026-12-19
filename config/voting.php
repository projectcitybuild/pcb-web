<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Server List Voting Sites
    |--------------------------------------------------------------------------
    |
    | Sites players can vote for the server on. Each vote rewards the player
    | with in-game currency. "cooldown_hours" is how often a player is allowed
    | to vote on that site.
    |
    */

    'sites' => [
        [
            'name' => 'Planet Minecraft',
            'url' => 'https://www.planetminecraft.com/server/project-city-build/vote/',
            'cooldown_hours' => 24,
        ],
        [
            'name' => 'Find MC Server',
            'url' => 'https://findmcserver.com/server/W20Rgac71O?vote=true',
            'cooldown_hours' => 24,
        ],
        [
            'name' => 'MinecraftServers.org',
            'url' => 'https://minecraftservers.org/vote/106817',
            'cooldown_hours' => 24,
        ],
        [
            'name' => 'Minecraft-Server.net',
            'url' => 'https://minecraft-server.net/vote/ProjectCityBuild/',
            'cooldown_hours' => 24,
        ],
        [
            'name' => 'TopG',
            'url' => 'https://topg.org/minecraft-servers/server-678366#vote',
            'cooldown_hours' => 24,
        ],
        [
            'name' => 'Minecraft MP',
            'url' => 'https://minecraft-mp.com/server/290843/vote/',
            'cooldown_hours' => 24,
        ],
        [
            'name' => 'Polymart',
            'url' => 'https://polymart.org/server/project-city-build.20/vote',
            'cooldown_hours' => 8,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Page Limits
    |--------------------------------------------------------------------------
    */

    'recent_votes_limit' => 10,

    'leaderboard_limit' => 25,

];
