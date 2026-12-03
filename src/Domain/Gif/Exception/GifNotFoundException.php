<?php

declare(strict_types=1);

namespace Domain\Gif\Exception;

use Domain\Gif\ValueObject\GifId;
use RuntimeException;

final class GifNotFoundException extends RuntimeException
{
    public static function withId(GifId $id): self
    {
        return new self(sprintf('GIF "%s" was not found.', $id->value));
    }
}
