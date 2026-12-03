<?php

declare(strict_types=1);

namespace Domain\User\ValueObject;

use InvalidArgumentException;

/**
 * Value Object: identificador de un usuario (entero positivo).
 */
final readonly class UserId
{
    public function __construct(public int $value)
    {
        if ($value < 1) {
            throw new InvalidArgumentException(sprintf('UserId must be a positive integer, %d given.', $value));
        }
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
