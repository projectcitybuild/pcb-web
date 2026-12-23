<?php

namespace App\Domains\ReviewDiscussions\Exceptions;

/**
 * The thread is known, but in another guild or channel than the one given
 */
final class ThreadLocationMismatchException extends \Exception {}
