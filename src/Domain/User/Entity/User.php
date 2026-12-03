<?php

declare(strict_types=1);

namespace Domain\User\Entity;

use Domain\User\ValueObject\Email;
use Domain\User\ValueObject\UserId;

final readonly class User
{
    public function __construct(
        public UserId $id,
        public string $name,
        public Email $email,
        public string $hashedPassword,
    ) {}
}
