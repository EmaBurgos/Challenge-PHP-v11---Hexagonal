<?php

declare(strict_types=1);

namespace Infrastructure\Auth;

use Application\Auth\Port\PasswordHasherInterface;
use Illuminate\Contracts\Hashing\Hasher;

/**
 * Adapter: verifica contraseñas con el Hasher de Laravel (bcrypt por defecto).
 */
final readonly class BcryptPasswordHasher implements PasswordHasherInterface
{
    public function __construct(private Hasher $hasher) {}

    public function check(string $plainPassword, string $hashedPassword): bool
    {
        return $this->hasher->check($plainPassword, $hashedPassword);
    }
}
