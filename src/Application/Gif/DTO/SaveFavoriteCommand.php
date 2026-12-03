<?php

declare(strict_types=1);

namespace Application\Gif\DTO;

/**
 * Datos de entrada del caso de uso Guardar GIF favorito.
 *
 * $requestedBy es el usuario autenticado (dueño del token); $userId es el
 * USER_ID que llega en el body de la petición.
 */
final readonly class SaveFavoriteCommand
{
    public function __construct(
        public int $requestedBy,
        public int $userId,
        public string $gifId,
        public string $alias,
    ) {}
}
