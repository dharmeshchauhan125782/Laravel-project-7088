<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A *expected* business-rule failure (event full, duplicate, closed, bad QR ...).
 * The message is safe to show to the user; $httpStatus is used by the JSON scanner endpoint.
 */
class RegistrationException extends RuntimeException
{
    public function __construct(string $message, public readonly int $httpStatus = 422, public readonly string $reason = 'invalid')
    {
        parent::__construct($message);
    }
}
