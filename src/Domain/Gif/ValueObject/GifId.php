<?php

declare(strict_types=1);

namespace Domain\Gif\ValueObject;

use InvalidArgumentException;

/**
 * Value Object: identificador de un GIF.
 *
 * Los IDs de GIPHY son alfanuméricos (p. ej. "xT4uQulxzV39haRFjG"); GIPHY
 * rechaza cualquier otro formato ("invalid GIF id"). Por eso el ID es un
 * string alfanumérico y no un número, aunque la consigna diga "numérico".
 */
final readonly class GifId
{
    public const MAX_LENGTH = 64;

    public string $value;

    public function __construct(string $value)
    {
        $value = trim($value);

        if ($value === '') {
            throw new InvalidArgumentException('GifId cannot be empty.');
        }

        if (strlen($value) > self::MAX_LENGTH || preg_match('/^[A-Za-z0-9]+$/', $value) !== 1) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid GIF id.', $value));
        }

        $this->value = $value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
