<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;
use Tests\Feature\Concerns\FakesGiphy;
use Tests\TestCase;

/**
 * GET /api/gifs/{id} (integración: HTTP + caso de uso + adapter de GIPHY).
 * GIPHY se simula con Http::fake(): ningún test sale a internet.
 */
final class GetGifByIdEndpointTest extends TestCase
{
    use FakesGiphy;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Passport::actingAs(User::factory()->create());
    }

    public function test_returns_the_gif(): void
    {
        Http::fake(['https://api.giphy.com/v1/gifs/abc123*' => Http::response(
            $this->giphyGifResponse($this->giphyGif('abc123', 'Funny Cat GIF')),
        )]);

        $this->getJson('/api/gifs/abc123')
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => 'abc123',
                'title' => 'Funny Cat GIF',
                'url' => 'https://media.giphy.com/media/abc123/giphy.gif',
                'preview_url' => 'https://media.giphy.com/media/abc123/giphy-preview.gif',
                'username' => 'giphy-user',
                'width' => 480,
                'height' => 270,
            ]]);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.giphy.com/v1/gifs/abc123?api_key=test-giphy-key');
    }

    public function test_returns_404_when_the_gif_does_not_exist(): void
    {
        Http::fake(['https://api.giphy.com/v1/gifs/*' => Http::response($this->giphyNotFoundResponse(), 404)]);

        $this->getJson('/api/gifs/missing123')
            ->assertNotFound()
            ->assertExactJson(['message' => 'GIF "missing123" was not found.']);
    }
}
