<?php

namespace App\Providers;

use Carbon\CarbonInterval;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Los tokens duran 30 minutos. Con CarbonInterval (y no now()->addMinutes()) expires_in queda en 1800 exactos.
        $lifetime = CarbonInterval::minutes((int) config('passport.token_ttl_minutes', 30));

        Passport::tokensExpireIn($lifetime);
        Passport::refreshTokensExpireIn($lifetime);
        Passport::personalAccessTokensExpireIn($lifetime);
    }
}
