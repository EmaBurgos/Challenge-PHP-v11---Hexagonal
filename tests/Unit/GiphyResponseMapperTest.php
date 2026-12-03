<?php

declare(strict_types=1);

namespace Tests\Unit;

use Infrastructure\Http\Giphy\GiphyResponseMapper;
use PHPUnit\Framework\TestCase;

/**
 * Traducción del JSON de GIPHY a la entidad Gif.
 * El mapper es PHP puro, así que se testea sin Laravel ni HTTP.
 */
final class GiphyResponseMapperTest extends TestCase
{
    public function test_maps_a_giphy_gif_object(): void
    {
        $gif = (new GiphyResponseMapper)->mapItem([
            'id' => 'xT4uQulxzV39haRFjG',
            'title' => 'Funny Cat GIF',
            'url' => 'https://giphy.com/gifs/xT4uQulxzV39haRFjG',
            'username' => 'giphy-user',
            'images' => [
                'original' => ['url' => 'https://media.giphy.com/original.gif', 'width' => '480', 'height' => '270'],
                'preview_gif' => ['url' => 'https://media.giphy.com/preview.gif'],
            ],
        ]);

        self::assertNotNull($gif);
        self::assertSame([
            'id' => 'xT4uQulxzV39haRFjG',
            'title' => 'Funny Cat GIF',
            'url' => 'https://media.giphy.com/original.gif',
            'preview_url' => 'https://media.giphy.com/preview.gif',
            'username' => 'giphy-user',
            'width' => 480,   // GIPHY lo envía como texto
            'height' => 270,
        ], $gif->toArray());
    }

    public function test_uses_fallbacks_when_optional_data_is_missing(): void
    {
        $gif = (new GiphyResponseMapper)->mapItem([
            'id' => 'abc123',
            'url' => 'https://giphy.com/gifs/abc123',
            'username' => '',
            'images' => [
                'fixed_height_small' => ['url' => 'https://media.giphy.com/small.gif'],
            ],
        ]);

        self::assertNotNull($gif);
        self::assertSame('', $gif->title);
        self::assertSame('https://giphy.com/gifs/abc123', $gif->url);               // sin images.original
        self::assertSame('https://media.giphy.com/small.gif', $gif->previewUrl);   // sin preview_gif
        self::assertNull($gif->username);                                          // username vacío
        self::assertNull($gif->width);
        self::assertNull($gif->height);
    }

    public function test_discards_items_without_a_valid_id(): void
    {
        $gifs = (new GiphyResponseMapper)->mapList([
            ['id' => 'abc123', 'title' => 'Valid'],
            ['title' => 'Without id'],
            ['id' => 'invalid-id-with-dashes', 'title' => 'Invalid id'],
            'not-an-array',
            ['id' => 'def456', 'title' => 'Also valid'],
        ]);

        self::assertCount(2, $gifs);
        self::assertSame('abc123', $gifs[0]->id->value);
        self::assertSame('def456', $gifs[1]->id->value);
    }
}
