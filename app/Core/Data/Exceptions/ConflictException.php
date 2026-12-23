<?php

namespace App\Core\Data\Exceptions;

use RuntimeException;

/**
 * The action does not fit the current state, such as deciding on something twice.
 *
 * Shown as HTTP 409 when it reaches a request (see bootstrap/app.php).
 */
class ConflictException extends RuntimeException {}
