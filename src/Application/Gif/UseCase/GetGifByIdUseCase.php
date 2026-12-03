<?php

declare(strict_types=1);

namespace Application\Gif\UseCase;

use Domain\Gif\Entity\Gif;
use Domain\Gif\Exception\GifNotFoundException;
use Domain\Gif\Exception\GifProviderUnavailableException;
use Domain\Gif\Repository\GifRepositoryInterface;
use Domain\Gif\ValueObject\GifId;
use InvalidArgumentException;

/**
 * Caso de uso: obtener la información de un GIF específico por su ID.
 */
final readonly class GetGifByIdUseCase
{
    public function __construct(private GifRepositoryInterface $gifs) {}

    /**
     * @throws InvalidArgumentException si el ID no tiene un formato válido
     * @throws GifNotFoundException si el GIF no existe
     * @throws GifProviderUnavailableException si el proveedor falla
     */
    public function execute(string $id): Gif
    {
        $gifId = new GifId($id);

        return $this->gifs->findById($gifId) ?? throw GifNotFoundException::withId($gifId);
    }
}
