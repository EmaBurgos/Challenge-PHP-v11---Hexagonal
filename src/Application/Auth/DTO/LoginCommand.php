<?php

declare(strict_types=1);

namespace Application\Auth\DTO;

final readonly class LoginCommand
{
    public function __construct(
        public string $email,
        public string $password,
    ) {}
}
