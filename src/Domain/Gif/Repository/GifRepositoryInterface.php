<?php

declare(strict_types=1);

namespace Domain\Gif\Repository;

use Domain\Gif\Entity\Gif;
use Domain\Gif\Exception\GifProviderUnavailableException;
use Domain\Gif\ValueObject\GifId;
use Domain\Gif\ValueObject\GifSearchResult;
use Domain\Shared\ValueObject\Pagination;

interface GifRepositoryInterface
{
    /**
     * @throws GifProviderUnavailableException
     */
    public function search(string $query, Pagination $pagination): GifSearchResult;

    /**
     * @throws GifProviderUnavailableException
     */
    public function findById(GifId $id): ?Gif;
}
