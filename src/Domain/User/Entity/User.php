<?php

declare(strict_types=1);

namespace Domain\User\Entity;

use Domain\User\ValueObject\Email;
use Domain\User\ValueObject\UserId;

/**
 * Entidad de dominio: usuario de la API.
 *
 * No conoce a Eloquent ni a Laravel: es un objeto PHP puro. La traducción
 * desde/hacia la base de datos la hace el repositorio de infraestructura.
 */
final readonly class User
{
    public function __construct(
        public UserId $id,
        public string $name,
        public Email $email,
        public string $hashedPassword,
    ) {}
}
