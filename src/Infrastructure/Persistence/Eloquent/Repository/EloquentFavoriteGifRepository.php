<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent\Repository;

use DateTimeImmutable;
use Domain\Gif\Entity\FavoriteGif;
use Domain\Gif\Exception\FavoriteAlreadyExistsException;
use Domain\Gif\Repository\FavoriteGifRepositoryInterface;
use Domain\Gif\ValueObject\Alias;
use Domain\Gif\ValueObject\GifId;
use Domain\User\ValueObject\UserId;
use Illuminate\Database\UniqueConstraintViolationException;
use Infrastructure\Persistence\Eloquent\Models\FavoriteGifModel;

/**
 * Adapter: implementa el puerto de favoritos con Eloquent (MySQL).
 */
final class EloquentFavoriteGifRepository implements FavoriteGifRepositoryInterface
{
    public function existsFor(UserId $userId, GifId $gifId): bool
    {
        return FavoriteGifModel::query()
            ->where('user_id', $userId->value)
            ->where('gif_id', $gifId->value)
            ->exists();
    }

    public function save(FavoriteGif $favorite): FavoriteGif
    {
        try {
            $model = FavoriteGifModel::query()->create([
                'user_id' => $favorite->userId->value,
                'gif_id' => $favorite->gifId->value,
                'alias' => $favorite->alias->value,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Dos requests simultáneos pueden pasar el chequeo existsFor();
            // el índice único (user_id, gif_id) es la garantía final.
            throw FavoriteAlreadyExistsException::forUserAndGif($favorite->userId, $favorite->gifId);
        }

        return $this->toDomain($model);
    }

    private function toDomain(FavoriteGifModel $model): FavoriteGif
    {
        return new FavoriteGif(
            id: (int) $model->id,
            userId: new UserId((int) $model->user_id),
            gifId: new GifId((string) $model->gif_id),
            alias: new Alias((string) $model->alias),
            createdAt: $model->created_at?->toDateTimeImmutable() ?? new DateTimeImmutable,
        );
    }
}
