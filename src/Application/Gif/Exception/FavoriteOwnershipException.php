<?php

declare(strict_types=1);

namespace Application\Gif\Exception;

use Domain\User\ValueObject\UserId;
use RuntimeException;

/**
 * Un usuario intentó guardar un favorito a nombre de otro usuario
 * (se traduce a HTTP 403 Forbidden).
 */
final class FavoriteOwnershipException extends RuntimeException
{
    public static function cannotSaveForAnotherUser(UserId $requestedBy, UserId $owner): self
    {
        return new self(sprintf(
            'User %d is not allowed to save favorites for user %d.',
            $requestedBy->value,
            $owner->value,
        ));
    }
}
