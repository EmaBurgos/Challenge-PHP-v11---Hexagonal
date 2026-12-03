<?php

declare(strict_types=1);

namespace Tests\Feature\Concerns;

/**
 * Respuestas falsas de GIPHY con la misma forma que la API real
 * (recortadas a los campos que usa la aplicación).
 * Se usan junto con Http::fake() para que los tests nunca llamen a GIPHY.
 */
trait FakesGiphy
{
    /**
     * Un "GIF Object" de GIPHY.
     *
     * @return array<string, mixed>
     */
    protected function giphyGif(string $id, string $title = 'Funny Cat GIF'): array
    {
        return [
            'type' => 'gif',
            'id' => $id,
            'url' => "https://giphy.com/gifs/{$id}",
            'title' => $title,
            'username' => 'giphy-user',
            'images' => [
                'original' => [
                    'url' => "https://media.giphy.com/media/{$id}/giphy.gif",
                    'width' => '480',
                    'height' => '270',
                ],
                'preview_gif' => [
                    'url' => "https://media.giphy.com/media/{$id}/giphy-preview.gif",
                    'width' => '76',
                    'height' => '43',
                ],
            ],
        ];
    }

    /**
     * Respuesta de GET /v1/gifs/{id} cuando el GIF existe.
     *
     * @param  array<string, mixed>  $gif
     * @return array<string, mixed>
     */
    protected function giphyGifResponse(array $gif): array
    {
        return [
            'data' => $gif,
            'meta' => ['status' => 200, 'msg' => 'OK', 'response_id' => 'test-response'],
        ];
    }

    /**
     * Respuesta real de GIPHY cuando el GIF no existe (HTTP 404).
     *
     * @return array<string, mixed>
     */
    protected function giphyNotFoundResponse(): array
    {
        return [
            'data' => [],
            'meta' => ['status' => 404, 'msg' => 'Not Found', 'response_id' => 'test-response'],
        ];
    }

    /**
     * Respuesta de GET /v1/gifs/search.
     *
     * @param  list<array<string, mixed>>  $gifs
     * @return array<string, mixed>
     */
    protected function giphySearchResponse(array $gifs, int $totalCount = 100, int $offset = 0): array
    {
        return [
            'data' => $gifs,
            'pagination' => [
                'total_count' => $totalCount,
                'count' => count($gifs),
                'offset' => $offset,
            ],
            'meta' => ['status' => 200, 'msg' => 'OK', 'response_id' => 'test-response'],
        ];
    }
}
