<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Infrastructure\Persistence\Eloquent\Models\FavoriteGifModel;
use Laravel\Passport\Passport;
use Tests\Feature\Concerns\FakesGiphy;
use Tests\TestCase;

/**
 * POST /api/favorites (integración: HTTP + caso de uso + GIPHY simulado + base de datos).
 */
final class FavoritesEndpointTest extends TestCase
{
    use FakesGiphy;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    public function test_saves_the_favorite_and_returns_201(): void
    {
        $user = $this->actingAsUser();
        Http::fake(['https://api.giphy.com/v1/gifs/abc123*' => Http::response(
            $this->giphyGifResponse($this->giphyGif('abc123')),
        )]);

        $this->postJson('/api/favorites', ['gif_id' => 'abc123', 'alias' => 'Funny cat', 'user_id' => $user->id])
            ->assertCreated()
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.gif_id', 'abc123')
            ->assertJsonPath('data.alias', 'Funny cat')
            ->assertJsonStructure(['data' => ['id', 'user_id', 'gif_id', 'alias', 'created_at']]);

        $this->assertDatabaseHas('favorite_gifs', [
            'user_id' => $user->id,
            'gif_id' => 'abc123',
            'alias' => 'Funny cat',
        ]);
    }

    public function test_returns_403_when_saving_for_another_user(): void
    {
        $user = $this->actingAsUser();
        $other = User::factory()->create();
        Http::fake();

        $this->postJson('/api/favorites', ['gif_id' => 'abc123', 'alias' => 'Not mine', 'user_id' => $other->id])
            ->assertForbidden()
            ->assertExactJson(['message' => "User {$user->id} is not allowed to save favorites for user {$other->id}."]);

        $this->assertDatabaseCount('favorite_gifs', 0);
        Http::assertNothingSent();
    }

    public function test_returns_409_when_the_favorite_already_exists(): void
    {
        $user = $this->actingAsUser();
        FavoriteGifModel::query()->create(['user_id' => $user->id, 'gif_id' => 'abc123', 'alias' => 'First time']);
        Http::fake();

        $this->postJson('/api/favorites', ['gif_id' => 'abc123', 'alias' => 'Second time', 'user_id' => $user->id])
            ->assertStatus(409)
            ->assertExactJson(['message' => "User {$user->id} already has GIF \"abc123\" as a favorite."]);

        $this->assertDatabaseCount('favorite_gifs', 1);
        // El duplicado se detecta en la base local, sin consultar a GIPHY.
        Http::assertNothingSent();
    }

    public function test_returns_422_when_the_required_fields_are_missing(): void
    {
        $this->actingAsUser();
        Http::fake();

        $this->postJson('/api/favorites', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['gif_id', 'alias', 'user_id']);

        Http::assertNothingSent();
    }

    public function test_requires_authentication(): void
    {
        Http::fake();

        $this->postJson('/api/favorites', ['gif_id' => 'abc123', 'alias' => 'Funny cat', 'user_id' => 1])
            ->assertUnauthorized();

        $this->assertDatabaseCount('favorite_gifs', 0);
        Http::assertNothingSent();
    }

    private function actingAsUser(): User
    {
        $user = User::factory()->create();
        Passport::actingAs($user);

        return $user;
    }
}
