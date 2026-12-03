<?php

declare(strict_types=1);

namespace Application\Auth\Port;

interface PasswordHasherInterface
{
    public function check(string $plainPassword, string $hashedPassword): bool;
}
