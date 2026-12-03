<?php

declare(strict_types=1);

namespace Application\Gif\UseCase;

use Application\Gif\DTO\SearchGifsQuery;
use Domain\Gif\Exception\GifProviderUnavailableException;
use Domain\Gif\Repository\GifRepositoryInterface;
use Domain\Gif\ValueObject\GifSearchResult;
use Domain\Shared\ValueObject\Pagination;

/**
 * Caso de uso: buscar GIFs por una frase o término.
 */
final readonly class SearchGifsUseCase
{
    public function __construct(private GifRepositoryInterface $gifs) {}

    /**
     * @throws GifProviderUnavailableException
     */
    public function execute(SearchGifsQuery $query): GifSearchResult
    {
        return $this->gifs->search(
            trim($query->query),
            Pagination::from($query->limit, $query->offset),
        );
    }
}
