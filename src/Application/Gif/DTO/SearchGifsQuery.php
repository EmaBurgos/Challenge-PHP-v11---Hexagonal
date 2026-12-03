<?php

declare(strict_types=1);

namespace Application\Gif\DTO;

/**
 * Datos de entrada del caso de uso Buscar GIFs.
 */
final readonly class SearchGifsQuery
{
    public function __construct(
        public string $query,
        public ?int $limit = null,
        public ?int $offset = null,
    ) {}
}
