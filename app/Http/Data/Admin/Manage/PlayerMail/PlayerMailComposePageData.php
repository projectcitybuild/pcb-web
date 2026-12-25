<?php

namespace App\Http\Data\Admin\Manage\PlayerMail;

use Spatie\LaravelData\Data;

class PlayerMailComposePageData extends Data
{
    public function __construct(
        public int $recipientCount,
        public string $sender,
    ) {}
}
