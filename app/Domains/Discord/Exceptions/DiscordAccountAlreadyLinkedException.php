<?php

namespace App\Domains\Discord\Exceptions;

use RuntimeException;

/**
 * The Discord user is linked to another account, or the account is linked to another Discord user.
 */
final class DiscordAccountAlreadyLinkedException extends RuntimeException {}
