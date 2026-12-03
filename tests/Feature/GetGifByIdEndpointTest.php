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
    }

    public function test_returns_the_gif(): void
    {
        $this->actingAsUser();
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
        $this->actingAsUser();
        Http::fake(['https://api.giphy.com/v1/gifs/*' => Http::response($this->giphyNotFoundResponse(), 404)]);

        $this->getJson('/api/gifs/missing123')
            ->assertNotFound()
            ->assertExactJson(['message' => 'GIF "missing123" was not found.']);

        // Un 404 no es un error transitorio: no se reintenta.
        Http::assertSentCount(1);
    }

    public function test_returns_422_for_a_malformed_id_without_calling_giphy(): void
    {
        $this->actingAsUser();
        Http::fake();

        $this->getJson('/api/gifs/id-que-no-existe-000000')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id']);

        Http::assertNothingSent();
    }

    public function test_requires_authentication(): void
    {
        Http::fake();

        $this->getJson('/api/gifs/abc123')->assertUnauthorized();

        Http::assertNothingSent();
    }

    public function test_returns_502_when_giphy_fails(): void
    {
        $this->actingAsUser();
        Http::fake(['https://api.giphy.com/v1/gifs/*' => Http::response(['message' => 'Service Unavailable'], 503)]);

        $this->getJson('/api/gifs/abc123')
            ->assertStatus(502)
            ->assertJsonPath('message', 'The GIF provider is currently unavailable. Please try again later.');
    }

    private function actingAsUser(): void
    {
        Passport::actingAs(User::factory()->create());
    }
}
