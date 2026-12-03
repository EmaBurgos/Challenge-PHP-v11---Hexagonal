<?php

declare(strict_types=1);

namespace Domain\User\ValueObject;

use InvalidArgumentException;

/**
 * Value Object: dirección de email válida y normalizada (sin espacios y en minúsculas).
 */
final readonly class Email
{
    public string $value;

    public function __construct(string $value)
    {
        $normalized = strtolower(trim($value));

        if (filter_var($normalized, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid email address.', $value));
        }

        $this->value = $normalized;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
