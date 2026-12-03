<?php

declare(strict_types=1);

namespace Application\Auth\DTO;

/**
 * Datos de entrada del caso de uso Login.
 */
final readonly class LoginCommand
{
    public function __construct(
        public string $email,
        public string $password,
    ) {}
}
