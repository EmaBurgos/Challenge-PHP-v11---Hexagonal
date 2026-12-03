<?php

namespace App\Providers;

use Application\Auth\Port\PasswordHasherInterface;
use Application\Auth\Port\TokenIssuerInterface;
use Domain\Audit\Repository\InteractionLogRepositoryInterface;
use Domain\Gif\Repository\FavoriteGifRepositoryInterface;
use Domain\Gif\Repository\GifRepositoryInterface;
use Domain\User\Repository\UserRepositoryInterface;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\ServiceProvider;
use Infrastructure\Auth\BcryptPasswordHasher;
use Infrastructure\Auth\PassportTokenIssuer;
use Infrastructure\Http\Giphy\GiphyHttpGifRepository;
use Infrastructure\Http\Giphy\GiphyResponseMapper;
use Infrastructure\Persistence\Eloquent\Repository\EloquentFavoriteGifRepository;
use Infrastructure\Persistence\Eloquent\Repository\EloquentInteractionLogRepository;
use Infrastructure\Persistence\Eloquent\Repository\EloquentUserRepository;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Puertos (interfaces) → adapters. Los casos de uso solo conocen las interfaces.
        $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
        $this->app->bind(PasswordHasherInterface::class, BcryptPasswordHasher::class);
        $this->app->bind(TokenIssuerInterface::class, PassportTokenIssuer::class);

        // GIPHY: api key, URL, timeout e intentos salen de config/services.php (.env).
        $this->app->bind(GifRepositoryInterface::class, fn (Application $app) => new GiphyHttpGifRepository(
            http: $app->make(HttpFactory::class),
            mapper: new GiphyResponseMapper,
            apiKey: (string) config('services.giphy.api_key'),
            baseUrl: (string) config('services.giphy.base_url'),
            timeout: (int) config('services.giphy.timeout', 10),
            attempts: (int) config('services.giphy.attempts', 2),
        ));

        $this->app->bind(FavoriteGifRepositoryInterface::class, EloquentFavoriteGifRepository::class);

        $this->app->bind(InteractionLogRepositoryInterface::class, EloquentInteractionLogRepository::class);
    }

    public function boot(): void {}
}
