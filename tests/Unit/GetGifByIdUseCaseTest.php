<?php

declare(strict_types=1);

namespace Tests\Unit;

use Application\Gif\UseCase\GetGifByIdUseCase;
use Domain\Gif\Entity\Gif;
use Domain\Gif\Exception\GifNotFoundException;
use Domain\Gif\Exception\GifProviderUnavailableException;
use Domain\Gif\Repository\GifRepositoryInterface;
use Domain\Gif\ValueObject\GifId;
use Domain\Gif\ValueObject\GifSearchResult;
use Domain\Shared\ValueObject\Pagination;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Caso de uso Buscar GIF por ID, aislado de GIPHY y de Laravel.
 */
final class GetGifByIdUseCaseTest extends TestCase
{
    public function test_returns_the_gif_when_it_exists(): void
    {
        $useCase = new GetGifByIdUseCase($this->catalogWith(
            new Gif(new GifId('abc123'), 'Funny Cat GIF', 'https://media.giphy.com/abc123.gif'),
        ));

        $gif = $useCase->execute('abc123');

        self::assertSame('abc123', $gif->id->value);
        self::assertSame('Funny Cat GIF', $gif->title);
    }

    public function test_throws_not_found_when_the_gif_does_not_exist(): void
    {
        $useCase = new GetGifByIdUseCase($this->catalogWith());

        $this->expectException(GifNotFoundException::class);
        $this->expectExceptionMessage('GIF "missing123" was not found.');

        $useCase->execute('missing123');
    }

    public function test_rejects_a_malformed_id(): void
    {
        // El catálogo tiene un GIF con ese "id", pero el formato es inválido:
        // la validación del dominio debe cortar antes.
        $useCase = new GetGifByIdUseCase($this->catalogWith(
            new Gif(new GifId('abc123'), 'Funny Cat GIF', 'https://media.giphy.com/abc123.gif'),
        ));

        $this->expectException(InvalidArgumentException::class);

        $useCase->execute('abc-123');
    }

    public function test_propagates_provider_failures(): void
    {
        $unavailableCatalog = new class implements GifRepositoryInterface
        {
            public function search(string $query, Pagination $pagination): GifSearchResult
            {
                throw GifProviderUnavailableException::unexpectedStatus(503);
            }

            public function findById(GifId $id): ?Gif
            {
                throw GifProviderUnavailableException::unexpectedStatus(503);
            }
        };

        $this->expectException(GifProviderUnavailableException::class);

        (new GetGifByIdUseCase($unavailableCatalog))->execute('abc123');
    }

    /**
     * Fake del catálogo: GIFs en memoria, búsqueda por ID.
     */
    private function catalogWith(Gif ...$gifs): GifRepositoryInterface
    {
        return new class($gifs) implements GifRepositoryInterface
        {
            /** @param list<Gif> $gifs */
            public function __construct(private readonly array $gifs) {}

            public function search(string $query, Pagination $pagination): GifSearchResult
            {
                return new GifSearchResult($this->gifs, count($this->gifs), $pagination);
            }

            public function findById(GifId $id): ?Gif
            {
                foreach ($this->gifs as $gif) {
                    if ($gif->id->equals($id)) {
                        return $gif;
                    }
                }

                return null;
            }
        };
    }
}
