<?php

declare(strict_types=1);

namespace Tests\Unit;

use Application\Auth\DTO\IssuedToken;
use Application\Auth\DTO\LoginCommand;
use Application\Auth\Exception\InvalidCredentialsException;
use Application\Auth\Port\PasswordHasherInterface;
use Application\Auth\Port\TokenIssuerInterface;
use Application\Auth\UseCase\LoginUseCase;
use DateTimeImmutable;
use Domain\User\Entity\User;
use Domain\User\Repository\UserRepositoryInterface;
use Domain\User\ValueObject\Email;
use Domain\User\ValueObject\UserId;
use PHPUnit\Framework\TestCase;

/**
 * Test unitario puro: sin Laravel, sin base de datos y sin Passport.
 * Los puertos se reemplazan por fakes escritos a mano (clases anónimas),
 * así los tests verifican resultados y no detalles de implementación.
 */
final class LoginUseCaseTest extends TestCase
{
    public function test_returns_token_on_valid_credentials(): void
    {
        $token = $this->useCase()->execute(new LoginCommand('demo@phptest.local', 'password'));

        self::assertSame('token-for-user-1', $token->accessToken);
        self::assertSame('Bearer', $token->tokenType);
        self::assertSame(1800, $token->expiresIn);
    }

    public function test_throws_when_user_not_found(): void
    {
        $this->expectException(InvalidCredentialsException::class);

        $this->useCase()->execute(new LoginCommand('nobody@phptest.local', 'password'));
    }

    public function test_throws_when_password_does_not_match(): void
    {
        $this->expectException(InvalidCredentialsException::class);

        $this->useCase()->execute(new LoginCommand('demo@phptest.local', 'wrong-password'));
    }

    /**
     * Caso de uso con un único usuario registrado: demo@phptest.local / password.
     */
    private function useCase(): LoginUseCase
    {
        $demoUser = new User(
            id: new UserId(1),
            name: 'Demo User',
            email: new Email('demo@phptest.local'),
            hashedPassword: 'hashed:password',
        );

        return new LoginUseCase($this->users($demoUser), $this->hasher(), $this->tokenIssuer());
    }

    /**
     * Fake del repositorio: usuarios en memoria, búsqueda por email.
     */
    private function users(User ...$users): UserRepositoryInterface
    {
        return new class($users) implements UserRepositoryInterface
        {
            /** @param list<User> $users */
            public function __construct(private readonly array $users) {}

            public function findByEmail(Email $email): ?User
            {
                foreach ($this->users as $user) {
                    if ($user->email->equals($email)) {
                        return $user;
                    }
                }

                return null;
            }
        };
    }

    /**
     * Fake del hasher: el "hash" de una contraseña X es "hashed:X".
     */
    private function hasher(): PasswordHasherInterface
    {
        return new class implements PasswordHasherInterface
        {
            public function check(string $plainPassword, string $hashedPassword): bool
            {
                return 'hashed:'.$plainPassword === $hashedPassword;
            }
        };
    }

    /**
     * Fake del emisor de tokens: el token identifica al usuario para el que se emitió.
     */
    private function tokenIssuer(): TokenIssuerInterface
    {
        return new class implements TokenIssuerInterface
        {
            public function issueFor(User $user): IssuedToken
            {
                return new IssuedToken(
                    accessToken: 'token-for-user-'.$user->id->value,
                    tokenType: 'Bearer',
                    expiresIn: 1800,
                    expiresAt: new DateTimeImmutable('+30 minutes'),
                );
            }
        };
    }
}
