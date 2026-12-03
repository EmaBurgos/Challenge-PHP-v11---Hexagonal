<?php

declare(strict_types=1);

namespace Application\Audit\DTO;

/**
 * Datos de entrada del caso de uso "Registrar interacción".
 * Los bodies ya llegan con los datos sensibles ocultos.
 */
final readonly class RegisterInteractionCommand
{
    /**
     * @param  array<array-key, mixed>|null  $requestBody
     * @param  array<array-key, mixed>|null  $responseBody
     */
    public function __construct(
        public ?int $userId,
        public string $service,
        public string $method,
        public string $path,
        public ?array $requestBody,
        public ?array $responseBody,
        public int $httpStatus,
        public string $ip,
    ) {}
}
