<?php

declare(strict_types=1);

namespace Domain\Gif\Exception;

use Domain\Gif\ValueObject\GifId;
use Domain\User\ValueObject\UserId;
use RuntimeException;

/**
 * El usuario ya tiene ese GIF como favorito (se traduce a HTTP 409 Conflict).
 */
final class FavoriteAlreadyExistsException extends RuntimeException
{
    public static function forUserAndGif(UserId $userId, GifId $gifId): self
    {
        return new self(sprintf('User %d already has GIF "%s" as a favorite.', $userId->value, $gifId->value));
    }
}
