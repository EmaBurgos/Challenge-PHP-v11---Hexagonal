<?php

declare(strict_types=1);

namespace Tests\Unit;

use Application\Gif\DTO\SearchGifsQuery;
use Application\Gif\UseCase\SearchGifsUseCase;
use Domain\Gif\Entity\Gif;
use Domain\Gif\Exception\GifProviderUnavailableException;
use Domain\Gif\Repository\GifRepositoryInterface;
use Domain\Gif\ValueObject\GifId;
use Domain\Gif\ValueObject\GifSearchResult;
use Domain\Shared\ValueObject\Pagination;
use PHPUnit\Framework\TestCase;

/**
 * Caso de uso Buscar GIFs, aislado de GIPHY y de Laravel.
 */
final class SearchGifsUseCaseTest extends TestCase
{
    public function test_searches_with_the_given_term_and_pagination(): void
    {
        $useCase = new SearchGifsUseCase($this->catalog());

        $result = $useCase->execute(new SearchGifsQuery('cats', limit: 10, offset: 20));

        self::assertSame(1, $result->count());
        self::assertSame('Result for "cats"', $result->gifs[0]->title);
        self::assertSame(10, $result->pagination->limit);
        self::assertSame(20, $result->pagination->offset);
    }

    public function test_applies_default_pagination(): void
    {
        $useCase = new SearchGifsUseCase($this->catalog());

        $result = $useCase->execute(new SearchGifsQuery('cats'));

        self::assertSame(Pagination::DEFAULT_LIMIT, $result->pagination->limit);
        self::assertSame(Pagination::DEFAULT_OFFSET, $result->pagination->offset);
    }

    public function test_trims_the_search_term(): void
    {
        $useCase = new SearchGifsUseCase($this->catalog());

        $result = $useCase->execute(new SearchGifsQuery('   cats  '));

        self::assertSame('Result for "cats"', $result->gifs[0]->title);
    }

    public function test_propagates_provider_failures(): void
    {
        $unavailableCatalog = new class implements GifRepositoryInterface
        {
            public function search(string $query, Pagination $pagination): GifSearchResult
            {
                throw GifProviderUnavailableException::unexpectedStatus(500);
            }

            public function findById(GifId $id): ?Gif
            {
                throw GifProviderUnavailableException::unexpectedStatus(500);
            }
        };

        $this->expectException(GifProviderUnavailableException::class);

        (new SearchGifsUseCase($unavailableCatalog))->execute(new SearchGifsQuery('cats'));
    }

    /**
     * Fake del catálogo: devuelve un GIF cuyo título refleja el término
     * recibido, y la misma paginación que le llegó.
     */
    private function catalog(): GifRepositoryInterface
    {
        return new class implements GifRepositoryInterface
        {
            public function search(string $query, Pagination $pagination): GifSearchResult
            {
                return new GifSearchResult(
                    gifs: [new Gif(new GifId('abc123'), sprintf('Result for "%s"', $query), 'https://media.giphy.com/abc123.gif')],
                    totalCount: 1,
                    pagination: $pagination,
                );
            }

            public function findById(GifId $id): ?Gif
            {
                return null; // no se usa en estos tests
            }
        };
    }
}
