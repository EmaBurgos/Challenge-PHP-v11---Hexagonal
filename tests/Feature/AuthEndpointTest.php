<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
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

    private const PROTECTED_TEST_URL = '/api/_test/me';

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpPassport();

        User::factory()->create([
            'email' => 'demo@phptest.local',
            'password' => 'password',
        ]);

        // Ruta protegida solo para estos tests: permite comprobar que el token
        // emitido autentica contra el guard "api" (Passport).
        Route::middleware('auth:api')->get(self::PROTECTED_TEST_URL, fn (Request $request) => [
            'email' => $request->user()->email,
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

        $this->assertDatabaseCount('oauth_access_tokens', 1);
    }

    public function test_the_issued_token_authenticates_requests(): void
    {
        $token = $this->postJson(self::LOGIN_URL, [
            'email' => 'demo@phptest.local',
            'password' => 'password',
        ])->json('access_token');

        $this->withToken($token)
            ->getJson(self::PROTECTED_TEST_URL)
            ->assertOk()
            ->assertJsonPath('email', 'demo@phptest.local');
    }

    public function test_login_fails_with_401_when_the_password_is_wrong(): void
    {
        $this->postJson(self::LOGIN_URL, [
            'email' => 'demo@phptest.local',
            'password' => 'wrong-password',
        ])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'The provided credentials are incorrect.']);

        $this->assertDatabaseCount('oauth_access_tokens', 0);
    }

    public function test_login_fails_with_401_when_the_email_is_not_registered(): void
    {
        $this->postJson(self::LOGIN_URL, [
            'email' => 'nobody@phptest.local',
            'password' => 'password',
        ])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'The provided credentials are incorrect.']);
    }

    public function test_login_validates_the_input_with_422(): void
    {
        $this->postJson(self::LOGIN_URL, ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_protected_routes_return_401_json_without_a_token(): void
    {
        $this->getJson(self::PROTECTED_TEST_URL)
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }

    public function test_protected_routes_return_401_json_even_without_accept_header(): void
    {
        // Sin "Accept: application/json" Laravel intentaría redirigir a /login;
        // la API debe responder igual 401 en JSON.
        $this->get(self::PROTECTED_TEST_URL)
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }

    public function test_an_invalid_token_is_rejected_with_401(): void
    {
        $this->withToken('this-is-not-a-valid-token')
            ->getJson(self::PROTECTED_TEST_URL)
            ->assertUnauthorized();
    }
}
