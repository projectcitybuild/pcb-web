<?php

namespace App\Core\Data\Exceptions;

use RuntimeException;

/**
 * The action cannot be completed right now, but may succeed when retried.
 *
 * Shown as HTTP 503 when it reaches a request (see bootstrap/app.php).
 */
class UnavailableException extends RuntimeException {}
