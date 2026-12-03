<?php

declare(strict_types=1);

namespace Domain\Shared\ValueObject;

use InvalidArgumentException;

/**
 * Value Object: paginación de una búsqueda (LIMIT / OFFSET).
 */
final readonly class Pagination
{
    public const DEFAULT_LIMIT = 25;

    public const MAX_LIMIT = 50;

    public const DEFAULT_OFFSET = 0;

    public const MAX_OFFSET = 4999;

    public function __construct(
        public int $limit,
        public int $offset,
    ) {
        if ($limit < 1 || $limit > self::MAX_LIMIT) {
            throw new InvalidArgumentException(sprintf('Limit must be between 1 and %d, %d given.', self::MAX_LIMIT, $limit));
        }

        if ($offset < 0 || $offset > self::MAX_OFFSET) {
            throw new InvalidArgumentException(sprintf('Offset must be between 0 and %d, %d given.', self::MAX_OFFSET, $offset));
        }
    }

    /**
     * Crea la paginación aplicando los valores por defecto cuando no se informan.
     */
    public static function from(?int $limit, ?int $offset): self
    {
        return new self($limit ?? self::DEFAULT_LIMIT, $offset ?? self::DEFAULT_OFFSET);
    }
}
