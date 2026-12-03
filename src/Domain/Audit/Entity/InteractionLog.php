<?php

declare(strict_types=1);

namespace Domain\Audit\Entity;

use DateTimeImmutable;
use Domain\User\ValueObject\UserId;

/**
 * Entidad de dominio: una interacción con la API (quién llamó a qué servicio,
 * con qué datos, qué se respondió y desde qué IP).
 *
 * Mientras no se persiste no tiene ID; el repositorio devuelve la versión guardada.
 */
final readonly class InteractionLog
{
    /**
     * @param  array<array-key, mixed>|null  $requestBody
     * @param  array<array-key, mixed>|null  $responseBody
     */
    public function __construct(
        public ?int $id,
        public ?UserId $userId,
        public string $service,
        public string $method,
        public string $path,
        public ?array $requestBody,
        public ?array $responseBody,
        public int $httpStatus,
        public string $ip,
        public DateTimeImmutable $createdAt,
    ) {}

    /**
     * Crea un registro nuevo (todavía no persistido) con la fecha actual.
     *
     * @param  array<array-key, mixed>|null  $requestBody
     * @param  array<array-key, mixed>|null  $responseBody
     */
    public static function create(
        ?UserId $userId,
        string $service,
        string $method,
        string $path,
        ?array $requestBody,
        ?array $responseBody,
        int $httpStatus,
        string $ip,
    ): self {
        return new self(
            id: null,
            userId: $userId,
            service: $service,
            method: $method,
            path: $path,
            requestBody: $requestBody,
            responseBody: $responseBody,
            httpStatus: $httpStatus,
            ip: $ip,
            createdAt: new DateTimeImmutable,
        );
    }
}
