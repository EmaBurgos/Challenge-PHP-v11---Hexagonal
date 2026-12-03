<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent\Repository;

use App\Models\User as UserModel;
use Domain\User\Entity\User;
use Domain\User\Repository\UserRepositoryInterface;
use Domain\User\ValueObject\Email;
use Domain\User\ValueObject\UserId;

/**
 * Adapter: implementa el puerto de usuarios con Eloquent (MySQL).
 *
 * Traduce el modelo Eloquent a la entidad de dominio, para que el resto
 * de la aplicación nunca dependa de Eloquent.
 */
final class EloquentUserRepository implements UserRepositoryInterface
{
    public function findByEmail(Email $email): ?User
    {
        $model = UserModel::query()->where('email', $email->value)->first();

        return $model === null ? null : $this->toDomain($model);
    }

    private function toDomain(UserModel $model): User
    {
        return new User(
            id: new UserId((int) $model->getKey()),
            name: (string) $model->name,
            email: new Email((string) $model->email),
            hashedPassword: (string) $model->password,
        );
    }
}
