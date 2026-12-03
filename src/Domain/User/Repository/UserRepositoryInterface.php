<?php

declare(strict_types=1);

namespace Domain\User\Repository;

use Domain\User\Entity\User;
use Domain\User\ValueObject\Email;

interface UserRepositoryInterface
{
    public function findByEmail(Email $email): ?User;
}
