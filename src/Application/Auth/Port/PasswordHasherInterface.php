<?php

declare(strict_types=1);

namespace Application\Auth\Port;

/**
 * Puerto: verifica una contraseña en texto plano contra su hash.
 */
interface PasswordHasherInterface
{
    public function check(string $plainPassword, string $hashedPassword): bool;
}
