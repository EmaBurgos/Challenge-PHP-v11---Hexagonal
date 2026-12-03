<?php

declare(strict_types=1);

namespace Domain\Gif\ValueObject;

use InvalidArgumentException;

/**
 * Value Object: nombre con el que un usuario guarda un GIF favorito.
 */
final readonly class Alias
{
    public const MAX_LENGTH = 100;

    public string $value;

    public function __construct(string $value)
    {
        $value = trim($value);

        if ($value === '') {
            throw new InvalidArgumentException('Alias cannot be empty.');
        }

        if (mb_strlen($value) > self::MAX_LENGTH) {
            throw new InvalidArgumentException(sprintf('Alias cannot be longer than %d characters.', self::MAX_LENGTH));
        }

        $this->value = $value;
    }
}
