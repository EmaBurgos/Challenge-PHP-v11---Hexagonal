<?php

declare(strict_types=1);

namespace Domain\Gif\ValueObject;

use Domain\Gif\Entity\Gif;
use Domain\Shared\ValueObject\Pagination;

/**
 * Resultado de una búsqueda: la página de GIFs encontrada y el total de
 * resultados disponibles (para que el cliente pueda paginar con LIMIT/OFFSET).
 */
final readonly class GifSearchResult
{
    /**
     * @param  list<Gif>  $gifs
     */
    public function __construct(
        public array $gifs,
        public int $totalCount,
        public Pagination $pagination,
    ) {}

    public function count(): int
    {
        return count($this->gifs);
    }
}
