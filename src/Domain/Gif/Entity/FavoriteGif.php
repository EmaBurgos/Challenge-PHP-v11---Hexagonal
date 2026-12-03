<?php

declare(strict_types=1);

namespace Domain\Gif\Entity;

use DateTimeImmutable;
use DateTimeInterface;
use Domain\Gif\ValueObject\Alias;
use Domain\Gif\ValueObject\GifId;
use Domain\User\ValueObject\UserId;

/**
 * Entidad de dominio: un GIF que un usuario guardó como favorito.
 *
 * Mientras no se persiste no tiene ID ni fecha de creación; el repositorio
 * devuelve la versión guardada con ambos datos.
 */
final readonly class FavoriteGif
{
    public function __construct(
        public ?int $id,
        public UserId $userId,
        public GifId $gifId,
        public Alias $alias,
        public ?DateTimeImmutable $createdAt = null,
    ) {}

    /**
     * Crea un favorito nuevo (todavía no persistido).
     */
    public static function create(UserId $userId, GifId $gifId, Alias $alias): self
    {
        return new self(null, $userId, $gifId, $alias);
    }

    /**
     * @return array{id: ?int, user_id: int, gif_id: string, alias: string, created_at: ?string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId->value,
            'gif_id' => $this->gifId->value,
            'alias' => $this->alias->value,
            'created_at' => $this->createdAt?->format(DateTimeInterface::ATOM),
        ];
    }
}
