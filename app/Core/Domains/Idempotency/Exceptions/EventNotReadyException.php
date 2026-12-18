<?php

namespace App\Core\Domains\Idempotency\Exceptions;

use RuntimeException;

final class EventNotReadyException extends RuntimeException {}
