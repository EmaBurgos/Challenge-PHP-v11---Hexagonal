<?php

declare(strict_types=1);

namespace Domain\User\Repository;

use Domain\User\Entity\User;
use Domain\User\ValueObject\Email;

/**
 * Puerto (port) de persistencia de usuarios.
 *
 * El dominio define QUÉ necesita; la infraestructura decide CÓMO
 * (Eloquent + MySQL en este proyecto).
 */
interface UserRepositoryInterface
{
    public function findByEmail(Email $email): ?User;
}
