<?php

declare(strict_types=1);

namespace Domain\Gif\Repository;

use Domain\Gif\Entity\FavoriteGif;
use Domain\Gif\Exception\FavoriteAlreadyExistsException;
use Domain\Gif\ValueObject\GifId;
use Domain\User\ValueObject\UserId;

/**
 * Puerto de persistencia de los GIFs favoritos.
 * La implementación (Eloquent + MySQL) vive en infraestructura.
 */
interface FavoriteGifRepositoryInterface
{
    public function existsFor(UserId $userId, GifId $gifId): bool;

    /**
     * Persiste el favorito y lo devuelve con su ID y fecha de creación.
     *
     * @throws FavoriteAlreadyExistsException si el usuario ya tiene ese GIF como favorito
     */
    public function save(FavoriteGif $favorite): FavoriteGif;
}
