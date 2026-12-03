<?php

declare(strict_types=1);

namespace Infrastructure\Http\Giphy;

use Domain\Gif\Entity\Gif;
use Domain\Gif\ValueObject\GifId;
use InvalidArgumentException;

/**
 * Traduce el JSON de GIPHY (GIF Object) a entidades de dominio.
 *
 * Es tolerante a campos faltantes: un dato opcional ausente queda en null,
 * y un ítem sin ID válido se descarta en lugar de romper toda la búsqueda.
 *
 * @see https://developers.giphy.com/docs/api/schema#gif-object
 */
final class GiphyResponseMapper
{
    /**
     * @param  array<mixed>  $items  el array "data" de la respuesta de GIPHY
     * @return list<Gif>
     */
    public function mapList(array $items): array
    {
        $gifs = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $gif = $this->mapItem($item);

            if ($gif !== null) {
                $gifs[] = $gif;
            }
        }

        return $gifs;
    }

    /**
     * @param  array<string, mixed>  $item  un GIF Object de GIPHY
     */
    public function mapItem(array $item): ?Gif
    {
        try {
            $id = new GifId((string) ($item['id'] ?? ''));
        } catch (InvalidArgumentException) {
            return null;
        }

        $original = $this->image($item, 'original');

        return new Gif(
            id: $id,
            title: (string) ($item['title'] ?? ''),
            url: $this->string($original['url'] ?? null) ?? $this->string($item['url'] ?? null) ?? '',
            previewUrl: $this->string($this->image($item, 'preview_gif')['url'] ?? null)
                ?? $this->string($this->image($item, 'fixed_height_small')['url'] ?? null),
            username: $this->string($item['username'] ?? null),
            width: $this->int($original['width'] ?? null),
            height: $this->int($original['height'] ?? null),
        );
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function image(array $item, string $rendition): array
    {
        $image = $item['images'][$rendition] ?? null;

        return is_array($image) ? $image : [];
    }

    private function string(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * GIPHY devuelve las dimensiones como texto (p. ej. "480").
     */
    private function int(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
