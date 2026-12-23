<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * User-safe error raised by ClaudeService.
 *
 * The message is written for end users and may be shown on screen.
 * Technical details belong in the application log, not in this exception.
 */
class AiServiceException extends RuntimeException
{
    public function __construct(string $message = '', int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
