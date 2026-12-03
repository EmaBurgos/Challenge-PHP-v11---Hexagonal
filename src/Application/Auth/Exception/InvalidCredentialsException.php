<?php

declare(strict_types=1);

namespace Application\Auth\Exception;

use RuntimeException;

final class InvalidCredentialsException extends RuntimeException
{
    public static function create(): self
    {
        return new self('The provided credentials are incorrect.');
    }
}
