<?php

declare(strict_types=1);

namespace Application\Auth\DTO;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Resultado del caso de uso Login: el token de acceso emitido.
 */
final readonly class IssuedToken
{
    public function __construct(
        public string $accessToken,
        public string $tokenType,
        public int $expiresIn,
        public DateTimeImmutable $expiresAt,
    ) {}

    /**
     * @return array{access_token: string, token_type: string, expires_in: int, expires_at: string}
     */
    public function toArray(): array
    {
        return [
            'access_token' => $this->accessToken,
            'token_type' => $this->tokenType,
            'expires_in' => $this->expiresIn,
            'expires_at' => $this->expiresAt->format(DateTimeInterface::ATOM),
        ];
    }
}
