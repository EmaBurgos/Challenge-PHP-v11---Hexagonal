<?php

namespace App\Providers;

use Carbon\CarbonInterval;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

/**
 * Configuración de OAuth2 (Laravel Passport).
 */
class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Los tokens expiran a los 30 minutos (config/passport.php -> token_ttl_minutes).
        $lifetime = CarbonInterval::minutes((int) config('passport.token_ttl_minutes', 30));

        Passport::tokensExpireIn($lifetime);
        Passport::refreshTokensExpireIn($lifetime);
        Passport::personalAccessTokensExpireIn($lifetime);
    }
}
