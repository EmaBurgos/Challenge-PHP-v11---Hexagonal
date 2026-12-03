<?php

declare(strict_types=1);

namespace Application\Auth\Port;

use Application\Auth\DTO\IssuedToken;
use Domain\User\Entity\User;

/**
 * Puerto: emite un token de acceso para un usuario ya autenticado.
 *
 * La implementación (adapter) usa Laravel Passport / OAuth2, pero el
 * caso de uso no lo sabe: solo depende de esta interfaz.
 */
interface TokenIssuerInterface
{
    public function issueFor(User $user): IssuedToken;
}
