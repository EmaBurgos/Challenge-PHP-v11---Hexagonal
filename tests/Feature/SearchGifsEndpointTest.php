<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Concerns\FakesGiphy;
use Tests\TestCase;

/**
 * GET /api/gifs (integración: HTTP + caso de uso + adapter de GIPHY).
 * GIPHY se simula con Http::fake(): ningún test sale a internet.
 */
final class SearchGifsEndpointTest extends TestCase
{
    use FakesGiphy;
    use RefreshDatabase;

    private const URL = '/api/gifs';

    private const GIPHY_SEARCH = 'https://api.giphy.com/v1/gifs/search*';

    protected function setUp(): void
    {
        parent::setUp();

        // Si algún test intentara llamar a una URL no simulada, falla.
        Http::preventStrayRequests();
    }

    public function test_returns_the_gifs_found_in_giphy(): void
    {
        $this->actingAsUser();
        Http::fake([self::GIPHY_SEARCH => Http::response($this->giphySearchResponse([
            $this->giphyGif('abc123', 'Funny Cat GIF'),
            $this->giphyGif('def456', 'Sleepy Cat GIF'),
        ], totalCount: 500))]);

        $this->getJson(self::URL.'?query=cats')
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
            ->assertJsonPath('data.1.id', 'def456')
            ->assertJsonPath('meta', [
                'query' => 'cats',
                'count' => 2,
                'total_count' => 500,
                'limit' => 25,
                'offset' => 0,
            ]);
    }

    public function test_sends_the_query_and_pagination_to_giphy(): void
    {
        $this->actingAsUser();
        Http::fake([self::GIPHY_SEARCH => Http::response($this->giphySearchResponse([]))]);

        $this->getJson(self::URL.'?query=funny%20cats&limit=10&offset=20')->assertOk();

        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://api.giphy.com/v1/gifs/search?')
            && $this->sentQuery($request) === [
                'api_key' => 'test-giphy-key',
                'q' => 'funny cats',
                'limit' => '10',
                'offset' => '20',
            ]);
    }

    public function test_applies_default_pagination_when_not_informed(): void
    {
        $this->actingAsUser();
        Http::fake([self::GIPHY_SEARCH => Http::response($this->giphySearchResponse([]))]);

        $this->getJson(self::URL.'?query=cats')
            ->assertOk()
            ->assertJsonPath('meta.limit', 25)
            ->assertJsonPath('meta.offset', 0);

        Http::assertSent(fn (Request $request): bool => $this->sentQuery($request)['limit'] === '25'
            && $this->sentQuery($request)['offset'] === '0');
    }

    public function test_returns_an_empty_collection_when_nothing_is_found(): void
    {
        $this->actingAsUser();
        Http::fake([self::GIPHY_SEARCH => Http::response($this->giphySearchResponse([], totalCount: 0))]);

        $this->getJson(self::URL.'?query=nothing-matches')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.count', 0)
            ->assertJsonPath('meta.total_count', 0);
    }

    public function test_requires_authentication(): void
    {
        Http::fake();

        $this->getJson(self::URL.'?query=cats')->assertUnauthorized();

        Http::assertNothingSent();
    }

    /**
     * @param  array<string, string>  $params
     */
    #[DataProvider('invalidQueryParameters')]
    public function test_validates_the_query_parameters_with_422(array $params, string $invalidField): void
    {
        $this->actingAsUser();
        Http::fake();

        $this->getJson(self::URL.'?'.http_build_query($params))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$invalidField]);

        Http::assertNothingSent();
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidQueryParameters(): array
    {
        return [
            'query missing' => [[], 'query'],
            'query too long for GIPHY' => [['query' => str_repeat('a', 51)], 'query'],
            'limit zero' => [['query' => 'cats', 'limit' => '0'], 'limit'],
            'limit above 50' => [['query' => 'cats', 'limit' => '51'], 'limit'],
            'limit not numeric' => [['query' => 'cats', 'limit' => 'abc'], 'limit'],
            'offset negative' => [['query' => 'cats', 'offset' => '-1'], 'offset'],
            'offset above 4999' => [['query' => 'cats', 'offset' => '5000'], 'offset'],
        ];
    }

    public function test_returns_502_and_retries_when_giphy_has_a_server_error(): void
    {
        $this->actingAsUser();
        Http::fake([self::GIPHY_SEARCH => Http::response(['message' => 'Internal error'], 500)]);

        $this->getJson(self::URL.'?query=cats')
            ->assertStatus(502)
            ->assertExactJson(['message' => 'The GIF provider is currently unavailable. Please try again later.']);

        // Error transitorio: se reintenta (2 intentos en total).
        Http::assertSentCount(2);
    }

    public function test_returns_502_without_retrying_when_giphy_rejects_the_api_key(): void
    {
        $this->actingAsUser();
        Http::fake([self::GIPHY_SEARCH => Http::response(['message' => 'Unauthorized'], 401)]);

        $this->getJson(self::URL.'?query=cats')->assertStatus(502);

        // Un 4xx no se arregla reintentando.
        Http::assertSentCount(1);
    }

    public function test_returns_502_when_giphy_is_unreachable(): void
    {
        $this->actingAsUser();
        Http::fake([self::GIPHY_SEARCH => Http::failedConnection()]);

        $this->getJson(self::URL.'?query=cats')
            ->assertStatus(502)
            ->assertJsonPath('message', 'The GIF provider is currently unavailable. Please try again later.');
    }

    private function actingAsUser(): void
    {
        Passport::actingAs(User::factory()->create());
    }

    /**
     * Parámetros del query string tal como viajaron en la URL hacia GIPHY.
     *
     * @return array<string, string>
     */
    private function sentQuery(Request $request): array
    {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return $query;
    }
}
