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

final readonly class SaveFavoriteGifUseCase
{
    public function __construct(
        private GifRepositoryInterface $gifs,
        private FavoriteGifRepositoryInterface $favorites,
    ) {}

    /**
     * @throws InvalidArgumentException
     * @throws FavoriteOwnershipException
     * @throws FavoriteAlreadyExistsException
     * @throws GifNotFoundException
     * @throws GifProviderUnavailableException
     */
    public function execute(SaveFavoriteCommand $command): FavoriteGif
    {
        $owner = new UserId($command->userId);
        $requestedBy = new UserId($command->requestedBy);

        // 403: solo se puede guardar un favorito para uno mismo.
        if (! $owner->equals($requestedBy)) {
            throw FavoriteOwnershipException::cannotSaveForAnotherUser($requestedBy, $owner);
        }

        $gifId = new GifId($command->gifId);
        $alias = new Alias($command->alias);

        // 409: consulta local, antes de llamar a GIPHY.
        if ($this->favorites->existsFor($owner, $gifId)) {
            throw FavoriteAlreadyExistsException::forUserAndGif($owner, $gifId);
        }

        // 404: el GIF tiene que existir en GIPHY. Es la llamada externa, por eso va al final.
        if ($this->gifs->findById($gifId) === null) {
            throw GifNotFoundException::withId($gifId);
        }

        return $this->favorites->save(FavoriteGif::create($owner, $gifId, $alias));
    }
}
