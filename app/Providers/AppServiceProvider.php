<?php

namespace App\Providers;

use Application\Auth\Port\PasswordHasherInterface;
use Application\Auth\Port\TokenIssuerInterface;
use Domain\User\Repository\UserRepositoryInterface;
use Illuminate\Support\ServiceProvider;
use Infrastructure\Auth\BcryptPasswordHasher;
use Infrastructure\Auth\PassportTokenIssuer;
use Infrastructure\Persistence\Eloquent\Repository\EloquentUserRepository;

/**
 * Composition root: conecta cada puerto (interface) con su adapter.
 *
 * Es el único lugar que sabe qué implementación concreta se usa. Para
 * cambiar de tecnología (p. ej. otro proveedor de tokens) alcanza con
 * cambiar el binding acá, sin tocar los casos de uso.
 */
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Auth / Usuarios
        $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
        $this->app->bind(PasswordHasherInterface::class, BcryptPasswordHasher::class);
        $this->app->bind(TokenIssuerInterface::class, PassportTokenIssuer::class);
    }

    public function boot(): void
    {
        //
    }
}
