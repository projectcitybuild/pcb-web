<?php

namespace App\Domains\MinecraftPlayerMail\Exceptions;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;

/**
 * A player tried to send mail to themselves, or to another player linked to the same account.
 * The message is shown directly to the player.
 */
final class MailToSelfException extends Exception implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct("You can't send mail to yourself.");
    }
}
