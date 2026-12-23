<?php

namespace App\Domains\Discord\Exceptions;

use RuntimeException;

/**
 * Discord could not tell us who signed in.
 */
final class DiscordIdentityUnverifiedException extends RuntimeException {}
