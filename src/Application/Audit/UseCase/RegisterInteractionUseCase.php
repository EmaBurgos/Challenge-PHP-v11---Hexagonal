<?php

declare(strict_types=1);

namespace Application\Audit\UseCase;

use Application\Audit\DTO\RegisterInteractionCommand;
use Domain\Audit\Entity\InteractionLog;
use Domain\Audit\Repository\InteractionLogRepositoryInterface;
use Domain\User\ValueObject\UserId;

/**
 * Caso de uso: Registrar una interacción con la API (auditoría).
 */
final readonly class RegisterInteractionUseCase
{
    public function __construct(
        private InteractionLogRepositoryInterface $logs,
    ) {}

    public function execute(RegisterInteractionCommand $command): InteractionLog
    {
        return $this->logs->save(InteractionLog::create(
            userId: $command->userId !== null ? new UserId($command->userId) : null,
            service: $command->service,
            method: $command->method,
            path: $command->path,
            requestBody: $command->requestBody,
            responseBody: $command->responseBody,
            httpStatus: $command->httpStatus,
            ip: $command->ip,
        ));
    }
}
