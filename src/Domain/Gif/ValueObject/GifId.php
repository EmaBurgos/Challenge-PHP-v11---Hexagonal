<?php

declare(strict_types=1);

namespace Domain\Gif\ValueObject;

use InvalidArgumentException;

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

        // Los IDs de GIPHY son alfanuméricos (ej. xUd1OEXqJjAywiWD66): por eso es string y no int.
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
