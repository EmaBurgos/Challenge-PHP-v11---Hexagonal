<?php

declare(strict_types=1);

namespace Application\Gif\UseCase;

use Application\Gif\DTO\SaveFavoriteCommand;
use Application\Gif\Exception\FavoriteOwnershipException;
use Domain\Gif\Entity\FavoriteGif;
use Domain\Gif\Exception\FavoriteAlreadyExistsException;
use Domain\Gif\Exception\GifNotFoundException;
use Domain\Gif\Exception\GifProviderUnavailableException;
use Domain\Gif\Repository\FavoriteGifRepositoryInterface;
use Domain\Gif\Repository\GifRepositoryInterface;
use Domain\Gif\ValueObject\Alias;
use Domain\Gif\ValueObject\GifId;
use Domain\User\ValueObject\UserId;
use InvalidArgumentException;

/**
 * Caso de uso: almacenar para un usuario un GIF favorito.
 *
 * Las verificaciones van de la más barata a la más cara:
 *  1. el usuario solo puede guardar favoritos propios       -> 403
 *  2. el favorito no puede estar repetido (consulta local)  -> 409
 *  3. el GIF debe existir en el proveedor (llamada externa) -> 404
 */
final readonly class SaveFavoriteGifUseCase
{
    public function __construct(
        private GifRepositoryInterface $gifs,
        private FavoriteGifRepositoryInterface $favorites,
    ) {}

    /**
     * @throws InvalidArgumentException si algún dato tiene un formato inválido
     * @throws FavoriteOwnershipException
     * @throws FavoriteAlreadyExistsException
     * @throws GifNotFoundException
     * @throws GifProviderUnavailableException
     */
    public function execute(SaveFavoriteCommand $command): FavoriteGif
    {
        $owner = new UserId($command->userId);
        $requestedBy = new UserId($command->requestedBy);

        if (! $owner->equals($requestedBy)) {
            throw FavoriteOwnershipException::cannotSaveForAnotherUser($requestedBy, $owner);
        }

        $gifId = new GifId($command->gifId);
        $alias = new Alias($command->alias);

        if ($this->favorites->existsFor($owner, $gifId)) {
            throw FavoriteAlreadyExistsException::forUserAndGif($owner, $gifId);
        }

        if ($this->gifs->findById($gifId) === null) {
            throw GifNotFoundException::withId($gifId);
        }

        return $this->favorites->save(FavoriteGif::create($owner, $gifId, $alias));
    }
}
