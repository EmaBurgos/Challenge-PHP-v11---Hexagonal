<?php

declare(strict_types=1);

namespace Application\Auth\UseCase;

use Application\Auth\DTO\IssuedToken;
use Application\Auth\DTO\LoginCommand;
use Application\Auth\Exception\InvalidCredentialsException;
use Application\Auth\Port\PasswordHasherInterface;
use Application\Auth\Port\TokenIssuerInterface;
use Domain\User\Repository\UserRepositoryInterface;
use Domain\User\ValueObject\Email;
use InvalidArgumentException;

final readonly class LoginUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private PasswordHasherInterface $hasher,
        private TokenIssuerInterface $tokenIssuer,
    ) {}

    /**
     * @throws InvalidCredentialsException
     */
    public function execute(LoginCommand $command): IssuedToken
    {
        try {
            $email = new Email($command->email);
        } catch (InvalidArgumentException) {
            throw InvalidCredentialsException::create();
        }

        $user = $this->users->findByEmail($email);

        // Mismo error si el email no existe o el password es incorrecto: no se revela qué usuarios existen.
        if ($user === null || ! $this->hasher->check($command->password, $user->hashedPassword)) {
            throw InvalidCredentialsException::create();
        }

        return $this->tokenIssuer->issueFor($user);
    }
}
