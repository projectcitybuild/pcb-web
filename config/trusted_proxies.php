<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Internal Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Comma-separated IPs or CIDR ranges of the internal reverse proxy network.
    | Docker assigns this subnet dynamically, so it is configured per
    | environment rather than hardcoded.
    |
    */

    'internal' => array_values(array_filter(array_map(
        trim(...),
        explode(',', (string) env('TRUSTED_PROXIES_INTERNAL', '')),
    ))),

];
