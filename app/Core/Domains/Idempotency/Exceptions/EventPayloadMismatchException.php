<?php

namespace App\Core\Domains\Idempotency\Exceptions;

use RuntimeException;

final class EventPayloadMismatchException extends RuntimeException {}
