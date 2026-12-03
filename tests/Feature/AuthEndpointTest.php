<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Feature\Concerns\SetsUpPassport;
use Tests\TestCase;

/**
 * POST /api/auth/login (integración completa: HTTP + caso de uso + Eloquent + Passport).
 */
final class AuthEndpointTest extends TestCase
{
    use RefreshDatabase;
    use SetsUpPassport;

    private const LOGIN_URL = '/api/auth/login';

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpPassport();

        User::factory()->create([
            'email' => 'demo@phptest.local',
            'password' => 'password',
        ]);
    }

    public function test_login_returns_a_bearer_token_that_expires_in_30_minutes(): void
    {
        $response = $this->postJson(self::LOGIN_URL, [
            'email' => 'demo@phptest.local',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'expires_at'])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('expires_in', 1800);

        // Passport (league/oauth2-server) usa el reloj real del sistema, por eso
        // se compara contra "ahora + 30 minutos" con unos segundos de tolerancia.
        $expiresAt = Carbon::parse($response->json('expires_at'));
        $this->assertEqualsWithDelta(now()->addMinutes(30)->getTimestamp(), $expiresAt->getTimestamp(), 5);
    }

    public function test_login_returns_401_when_the_password_is_wrong(): void
    {
        $this->postJson(self::LOGIN_URL, [
            'email' => 'demo@phptest.local',
            'password' => 'wrong-password',
        ])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'The provided credentials are incorrect.']);

        $this->assertDatabaseCount('oauth_access_tokens', 0);
    }

    public function test_login_returns_422_when_the_input_is_invalid(): void
    {
        $this->postJson(self::LOGIN_URL, ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }
}
