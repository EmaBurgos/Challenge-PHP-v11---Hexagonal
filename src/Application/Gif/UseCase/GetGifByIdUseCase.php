<?php

declare(strict_types=1);

namespace Application\Gif\UseCase;

use Domain\Gif\Entity\Gif;
use Domain\Gif\Exception\GifNotFoundException;
use Domain\Gif\Exception\GifProviderUnavailableException;
use Domain\Gif\Repository\GifRepositoryInterface;
use Domain\Gif\ValueObject\GifId;
use InvalidArgumentException;

final readonly class GetGifByIdUseCase
{
    public function __construct(private GifRepositoryInterface $gifs) {}

    /**
     * @throws InvalidArgumentException
     * @throws GifNotFoundException
     * @throws GifProviderUnavailableException
     */
    public function execute(string $id): Gif
    {
        $gifId = new GifId($id);

        return $this->gifs->findById($gifId) ?? throw GifNotFoundException::withId($gifId);
    }
}
