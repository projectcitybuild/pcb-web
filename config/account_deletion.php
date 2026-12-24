<?php

return [

    /*
     * Secret for hashing the email addresses of deleted accounts. Changing it stops old hashes from matching.
     * The application key is used if this is empty.
     */
    'hash_key' => env('ACCOUNT_DELETION_HASH_KEY') ?: env('APP_KEY'),

];
