<?php

declare(strict_types=1);

namespace Application\Gif\DTO;

final readonly class SaveFavoriteCommand
{
    public function __construct(
        public int $requestedBy,
        public int $userId,
        public string $gifId,
        public string $alias,
    ) {}
}
