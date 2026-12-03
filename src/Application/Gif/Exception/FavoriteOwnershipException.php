<?php

declare(strict_types=1);

namespace Application\Gif\Exception;

use Domain\User\ValueObject\UserId;
use RuntimeException;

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
