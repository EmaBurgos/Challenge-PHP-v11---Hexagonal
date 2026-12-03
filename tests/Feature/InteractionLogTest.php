<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Infrastructure\Persistence\Eloquent\Models\InteractionLogModel;
use Laravel\Passport\Passport;
use Tests\Feature\Concerns\FakesGiphy;
use Tests\Feature\Concerns\SetsUpPassport;
use Tests\TestCase;

/**
 * Auditoría: cada request a la API queda registrado en interaction_logs.
 */
final class InteractionLogTest extends TestCase
{
    use FakesGiphy;
    use RefreshDatabase;
    use SetsUpPassport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpPassport();
        Http::preventStrayRequests();
    }

    public function test_login_is_logged_without_the_password_or_the_token(): void
    {
        User::factory()->create(['email' => 'demo@phptest.local', 'password' => 'password']);

        $this->postJson('/api/auth/login', ['email' => 'demo@phptest.local', 'password' => 'password'])
            ->assertOk();

        $log = InteractionLogModel::query()->sole();

        self::assertSame('auth.login', $log->service);
        self::assertSame('POST', $log->method);
        self::assertSame('/api/auth/login', $log->path);
        self::assertSame(200, $log->http_status);
        self::assertSame('127.0.0.1', $log->ip);
        self::assertNull($log->user_id);
        self::assertSame(['email' => 'demo@phptest.local', 'password' => '***'], $log->request_body);
        self::assertSame('***', $log->response_body['access_token']);
        self::assertSame('Bearer', $log->response_body['token_type']);
    }

    public function test_failed_requests_are_also_logged(): void
    {
        Http::fake();

        // 401 del caso de uso (credenciales incorrectas)...
        $this->postJson('/api/auth/login', ['email' => 'nobody@phptest.local', 'password' => 'whatever'])
            ->assertUnauthorized();
        // ...y 401 del middleware de autenticación (sin token): la auditoría
        // corre antes que "auth:api", así que también lo registra.
        $this->getJson('/api/gifs?query=cats')->assertUnauthorized();

        $logs = InteractionLogModel::query()->orderBy('id')->get();

        self::assertCount(2, $logs);
        self::assertSame(['auth.login', 401], [$logs[0]->service, $logs[0]->http_status]);
        self::assertSame(['message' => 'The provided credentials are incorrect.'], $logs[0]->response_body);
        self::assertSame(['gifs.search', 401], [$logs[1]->service, $logs[1]->http_status]);
        self::assertNull($logs[1]->user_id);
        Http::assertNothingSent();
    }

    public function test_authenticated_requests_are_logged_with_the_user(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user);
        Http::fake(['https://api.giphy.com/v1/gifs/search*' => Http::response(
            $this->giphySearchResponse([$this->giphyGif('abc123')]),
        )]);

        $this->getJson('/api/gifs?query=cats')->assertOk();

        $log = InteractionLogModel::query()->sole();

        self::assertSame($user->id, $log->user_id);
        self::assertSame('gifs.search', $log->service);
        self::assertSame('GET', $log->method);
        self::assertSame(['query' => 'cats'], $log->request_body);
        self::assertSame('abc123', $log->response_body['data'][0]['id']);
    }
}
