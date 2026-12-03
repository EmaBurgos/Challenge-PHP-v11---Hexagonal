<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent\Repository;

use Domain\Audit\Entity\InteractionLog;
use Domain\Audit\Repository\InteractionLogRepositoryInterface;
use Domain\User\ValueObject\UserId;
use Infrastructure\Persistence\Eloquent\Models\InteractionLogModel;

/**
 * Adapter: implementa el puerto de auditoría con Eloquent (MySQL).
 */
final class EloquentInteractionLogRepository implements InteractionLogRepositoryInterface
{
    public function save(InteractionLog $log): InteractionLog
    {
        $model = InteractionLogModel::query()->create([
            'user_id' => $log->userId?->value,
            'service' => $log->service,
            'method' => $log->method,
            'path' => $log->path,
            'request_body' => $log->requestBody,
            'response_body' => $log->responseBody,
            'http_status' => $log->httpStatus,
            'ip' => $log->ip,
            'created_at' => $log->createdAt,
        ]);

        return new InteractionLog(
            id: (int) $model->id,
            userId: $model->user_id !== null ? new UserId((int) $model->user_id) : null,
            service: $model->service,
            method: $model->method,
            path: $model->path,
            requestBody: $model->request_body,
            responseBody: $model->response_body,
            httpStatus: (int) $model->http_status,
            ip: $model->ip,
            createdAt: $model->created_at->toDateTimeImmutable(),
        );
    }
}
