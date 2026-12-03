<?php

declare(strict_types=1);

namespace Domain\Gif\Repository;

use Domain\Gif\Entity\FavoriteGif;
use Domain\Gif\Exception\FavoriteAlreadyExistsException;
use Domain\Gif\ValueObject\GifId;
use Domain\User\ValueObject\UserId;

interface FavoriteGifRepositoryInterface
{
    public function existsFor(UserId $userId, GifId $gifId): bool;

    /**
     * @throws FavoriteAlreadyExistsException
     */
    public function save(FavoriteGif $favorite): FavoriteGif;
}
