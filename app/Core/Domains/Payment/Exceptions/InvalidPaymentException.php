<?php

namespace App\Core\Domains\Payment\Exceptions;

use DomainException;

/**
 * A payment has an amount or quantity that cannot be fulfilled.
 *
 * Payments are processed by queued listeners, so this must be reported rather than turned into an HTTP response.
 */
final class InvalidPaymentException extends DomainException {}
