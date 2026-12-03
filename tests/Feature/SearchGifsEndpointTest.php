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

final class SearchGifsEndpointTest extends TestCase
{
    use FakesGiphy;
    use RefreshDatabase;

    private const URL = '/api/gifs';

    private const GIPHY_SEARCH = 'https://api.giphy.com/v1/gifs/search*';

    protected function setUp(): void
    {
        parent::setUp();

        // Ningún test sale a internet: un request a GIPHY sin Http::fake() hace fallar el test.
        Http::preventStrayRequests();
    }

    public function test_returns_the_gifs_found_in_giphy(): void
    {
        $this->actingAsUser();
        Http::fake([self::GIPHY_SEARCH => Http::response($this->giphySearchResponse([
            $this->giphyGif('abc123', 'Funny Cat GIF'),
            $this->giphyGif('def456', 'Sleepy Cat GIF'),
        ], totalCount: 500, offset: 20))]);

        $this->getJson(self::URL.'?query=cats&limit=10&offset=20')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0', [
                'id' => 'abc123',
                'title' => 'Funny Cat GIF',
                'url' => 'https://media.giphy.com/media/abc123/giphy.gif',
                'preview_url' => 'https://media.giphy.com/media/abc123/giphy-preview.gif',
                'username' => 'giphy-user',
                'width' => 480,
                'height' => 270,
            ])
            ->assertJsonPath('meta', [
                'query' => 'cats',
                'count' => 2,
                'total_count' => 500,
                'limit' => 10,
                'offset' => 20,
            ]);

        Http::assertSent(function (Request $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $query === ['api_key' => 'test-giphy-key', 'q' => 'cats', 'limit' => '10', 'offset' => '20'];
        });
    }

    public function test_requires_authentication(): void
    {
        Http::fake();

        $this->getJson(self::URL.'?query=cats')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);

        Http::assertNothingSent();
    }

    public function test_returns_422_when_the_query_is_missing(): void
    {
        $this->actingAsUser();
        Http::fake();

        $this->getJson(self::URL)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['query']);

        Http::assertNothingSent();
    }

    public function test_returns_502_when_giphy_fails(): void
    {
        $this->actingAsUser();
        Http::fake([self::GIPHY_SEARCH => Http::response(['message' => 'Internal error'], 500)]);

        $this->getJson(self::URL.'?query=cats')
            ->assertStatus(502)
            ->assertExactJson(['message' => 'The GIF provider is currently unavailable. Please try again later.']);

        Http::assertSentCount(2);
    }

    private function actingAsUser(): void
    {
        Passport::actingAs(User::factory()->create());
    }
}
