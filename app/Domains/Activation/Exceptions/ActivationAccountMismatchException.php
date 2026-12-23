<?php

namespace App\Domains\Activation\Exceptions;

/**
 * The activation token belongs to another account
 */
final class ActivationAccountMismatchException extends \Exception {}
