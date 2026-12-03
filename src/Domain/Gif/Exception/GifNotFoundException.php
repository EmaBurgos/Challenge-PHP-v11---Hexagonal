<?php

declare(strict_types=1);

namespace Domain\Gif\Exception;

use Domain\Gif\ValueObject\GifId;
use RuntimeException;

/**
 * El GIF solicitado no existe (se traduce a HTTP 404).
 */
final class GifNotFoundException extends RuntimeException
{
    public static function withId(GifId $id): self
    {
        return new self(sprintf('GIF "%s" was not found.', $id->value));
    }
}
