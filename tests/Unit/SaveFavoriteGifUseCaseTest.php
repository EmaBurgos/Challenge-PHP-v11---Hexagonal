<?php

declare(strict_types=1);

namespace Tests\Unit;

use Application\Gif\DTO\SaveFavoriteCommand;
use Application\Gif\Exception\FavoriteOwnershipException;
use Application\Gif\UseCase\SaveFavoriteGifUseCase;
use DateTimeImmutable;
use Domain\Gif\Entity\FavoriteGif;
use Domain\Gif\Entity\Gif;
use Domain\Gif\Exception\FavoriteAlreadyExistsException;
use Domain\Gif\Exception\GifNotFoundException;
use Domain\Gif\Repository\FavoriteGifRepositoryInterface;
use Domain\Gif\Repository\GifRepositoryInterface;
use Domain\Gif\ValueObject\Alias;
use Domain\Gif\ValueObject\GifId;
use Domain\Gif\ValueObject\GifSearchResult;
use Domain\Shared\ValueObject\Pagination;
use Domain\User\ValueObject\UserId;
use PHPUnit\Framework\TestCase;

/**
 * Caso de uso Guardar GIF favorito, aislado de GIPHY, Eloquent y Laravel.
 */
final class SaveFavoriteGifUseCaseTest extends TestCase
{
    public function test_saves_the_favorite_for_the_authenticated_user(): void
    {
        $favorites = $this->favorites();
        $useCase = new SaveFavoriteGifUseCase($this->catalogWith('abc123'), $favorites);

        $favorite = $useCase->execute(new SaveFavoriteCommand(requestedBy: 1, userId: 1, gifId: 'abc123', alias: 'Funny cat'));

        self::assertSame(1, $favorite->id);
        self::assertSame(1, $favorite->userId->value);
        self::assertSame('abc123', $favorite->gifId->value);
        self::assertSame('Funny cat', $favorite->alias->value);
        self::assertTrue($favorites->existsFor(new UserId(1), new GifId('abc123')));
    }

    public function test_forbids_saving_a_favorite_for_another_user(): void
    {
        $favorites = $this->favorites();
        $useCase = new SaveFavoriteGifUseCase($this->catalogWith('abc123'), $favorites);

        try {
            $useCase->execute(new SaveFavoriteCommand(requestedBy: 1, userId: 2, gifId: 'abc123', alias: 'Not mine'));
            self::fail('A FavoriteOwnershipException was expected.');
        } catch (FavoriteOwnershipException) {
            // esperado
        }

        self::assertFalse($favorites->existsFor(new UserId(2), new GifId('abc123')));
    }

    public function test_throws_when_favorite_already_exists(): void
    {
        $alreadySaved = new FavoriteGif(7, new UserId(1), new GifId('abc123'), new Alias('First time'));
        $useCase = new SaveFavoriteGifUseCase($this->catalogWith('abc123'), $this->favorites($alreadySaved));

        $this->expectException(FavoriteAlreadyExistsException::class);

        $useCase->execute(new SaveFavoriteCommand(1, 1, 'abc123', 'Second time'));
    }

    public function test_throws_when_gif_does_not_exist_in_giphy(): void
    {
        $favorites = $this->favorites();
        $useCase = new SaveFavoriteGifUseCase($this->catalogWith('abc123'), $favorites);

        try {
            $useCase->execute(new SaveFavoriteCommand(1, 1, 'missing123', 'Ghost'));
            self::fail('A GifNotFoundException was expected.');
        } catch (GifNotFoundException) {
            // esperado
        }

        self::assertFalse($favorites->existsFor(new UserId(1), new GifId('missing123')));
    }

    /**
     * Fake del repositorio de favoritos: guarda en memoria y asigna IDs correlativos.
     */
    private function favorites(FavoriteGif ...$existing): FavoriteGifRepositoryInterface
    {
        return new class($existing) implements FavoriteGifRepositoryInterface
        {
            /** @param list<FavoriteGif> $saved */
            public function __construct(private array $saved) {}

            public function existsFor(UserId $userId, GifId $gifId): bool
            {
                foreach ($this->saved as $favorite) {
                    if ($favorite->userId->equals($userId) && $favorite->gifId->equals($gifId)) {
                        return true;
                    }
                }

                return false;
            }

            public function save(FavoriteGif $favorite): FavoriteGif
            {
                $persisted = new FavoriteGif(
                    id: count($this->saved) + 1,
                    userId: $favorite->userId,
                    gifId: $favorite->gifId,
                    alias: $favorite->alias,
                    createdAt: new DateTimeImmutable('2026-12-03T12:00:00+00:00'),
                );

                $this->saved[] = $persisted;

                return $persisted;
            }
        };
    }

    /**
     * Fake del catálogo: solo existen los GIFs con los IDs indicados.
     */
    private function catalogWith(string ...$existingIds): GifRepositoryInterface
    {
        return new class($existingIds) implements GifRepositoryInterface
        {
            /** @param list<string> $existingIds */
            public function __construct(private readonly array $existingIds) {}

            public function search(string $query, Pagination $pagination): GifSearchResult
            {
                return new GifSearchResult([], 0, $pagination);
            }

            public function findById(GifId $id): ?Gif
            {
                return in_array($id->value, $this->existingIds, true)
                    ? new Gif($id, 'A GIF', "https://media.giphy.com/{$id->value}.gif")
                    : null;
            }
        };
    }
}
