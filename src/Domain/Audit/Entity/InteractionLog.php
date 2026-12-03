<?php

declare(strict_types=1);

namespace Domain\Audit\Entity;

use DateTimeImmutable;
use Domain\User\ValueObject\UserId;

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
