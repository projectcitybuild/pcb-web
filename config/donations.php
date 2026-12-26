<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Target Funding
    |--------------------------------------------------------------------------
    |
    | The total annual cost of all our services
    |
    */
    'target_funding' => 1000,

    /*
    |--------------------------------------------------------------------------
    | AUD to USD Rate
    |--------------------------------------------------------------------------
    |
    | How many US dollars one Australian dollar is worth. Staff enter donations
    | by hand in AUD, and this fixed rate gives a rough estimate in USD
    |
    */
    'aud_to_usd_rate' => 0.65,

    /*
    |--------------------------------------------------------------------------
    | Stripe Price IDs
    |--------------------------------------------------------------------------
    |
    | Price IDs for each donation tier and payment type
    |
    */
    'price_ids' => [
        'copper' => [
            'one_off' => env(key: 'STRIPE_PRICE_ID_COPPER_ONEOFF', default: 'price_1JJL5mAtUyfM4v5IJNHp1Tk2'),
            'subscription' => env(key: 'STRIPE_PRICE_ID_COPPER_SUBSCRIPTION', default: 'price_1JJL5mAtUyfM4v5ISwJrrVur'),
        ],
        'iron' => [
            'one_off' => env(key: 'STRIPE_PRICE_ID_IRON_ONEOFF', default: 'price_1JJL63AtUyfM4v5ILyrs2uxw'),
            'subscription' => env(key: 'STRIPE_PRICE_ID_IRON_SUBSCRIPTION', default: 'price_1JJL63AtUyfM4v5IoVomtPRZ'),
        ],
        'diamond' => [
            'one_off' => env(key: 'STRIPE_PRICE_ID_DIAMOND_ONEOFF', default: 'price_1JJL6RAtUyfM4v5Ih3kg7UDM'),
            'subscription' => env(key: 'STRIPE_PRICE_ID_DIAMOND_SUBSCRIPTION', default: 'price_1JJL6RAtUyfM4v5IP77eRPER'),
        ],
    ],
];
