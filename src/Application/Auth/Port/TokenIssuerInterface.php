<?php

declare(strict_types=1);

namespace Application\Auth\Port;

use Application\Auth\DTO\IssuedToken;
use Domain\User\Entity\User;

interface TokenIssuerInterface
{
    public function issueFor(User $user): IssuedToken;
}
