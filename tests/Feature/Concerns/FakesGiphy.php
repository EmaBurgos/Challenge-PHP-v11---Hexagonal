<?php

declare(strict_types=1);

namespace Tests\Feature\Concerns;

trait FakesGiphy
{
    /**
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
