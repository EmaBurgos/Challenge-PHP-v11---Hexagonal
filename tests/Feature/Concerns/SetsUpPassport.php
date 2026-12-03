<?php

declare(strict_types=1);

namespace Tests\Feature\Concerns;

use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;

/**
 * Prepara Passport para los tests de integración:
 *  - claves RSA propias en un directorio temporal (no pisa las de storage/),
 *  - un Personal Access Client en la base de datos de test.
 */
trait SetsUpPassport
{
    protected function setUpPassport(): void
    {
        $keysPath = sys_get_temp_dir().'/passport-test-keys';

        Passport::loadKeysFrom($keysPath);

        if (! file_exists($keysPath.'/oauth-private.key')) {
            if (! is_dir($keysPath)) {
                mkdir($keysPath, 0700, true);
            }

            Artisan::call('passport:keys', ['--force' => true, '--length' => 2048]);
        }

        $this->app->make(ClientRepository::class)
            ->createPersonalAccessClient(null, 'Test Personal Access Client', 'http://localhost');
    }
}
