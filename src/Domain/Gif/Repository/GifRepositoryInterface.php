<?php

declare(strict_types=1);

namespace Domain\Gif\Repository;

use Domain\Gif\Entity\Gif;
use Domain\Gif\Exception\GifProviderUnavailableException;
use Domain\Gif\ValueObject\GifId;
use Domain\Gif\ValueObject\GifSearchResult;
use Domain\Shared\ValueObject\Pagination;

/**
 * Puerto: catálogo de GIFs.
 *
 * El dominio no sabe que los GIFs vienen de GIPHY por HTTP; eso lo decide
 * el adapter de infraestructura (GiphyHttpGifRepository).
 */
interface GifRepositoryInterface
{
    /**
     * @throws GifProviderUnavailableException si el proveedor no responde o falla
     */
    public function search(string $query, Pagination $pagination): GifSearchResult;

    /**
     * Devuelve el GIF, o null si no existe.
     *
     * @throws GifProviderUnavailableException si el proveedor no responde o falla
     */
    public function findById(GifId $id): ?Gif;
}
