<?php

declare(strict_types=1);

namespace Infrastructure\Auth;

use App\Models\User as UserModel;
use Application\Auth\DTO\IssuedToken;
use Application\Auth\Port\TokenIssuerInterface;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;
use Domain\User\Entity\User;
use Laravel\Passport\Passport;
use RuntimeException;

/**
 * Adapter: emite tokens OAuth2 (JWT Bearer) con Laravel Passport, usando
 * el Personal Access Client. La duración la define AuthServiceProvider.
 */
final class PassportTokenIssuer implements TokenIssuerInterface
{
    private const TOKEN_NAME = 'api-access';

    private const TOKEN_TYPE = 'Bearer';

    public function issueFor(User $user): IssuedToken
    {
        $model = UserModel::query()->find($user->id->value);

        if ($model === null) {
            throw new RuntimeException('Eloquent user not found while issuing the access token.');
        }

        $result = $model->createToken(self::TOKEN_NAME);

        $lifetimeInSeconds = (int) CarbonInterval::instance(Passport::personalAccessTokensExpireIn())->totalSeconds;

        $expiresAt = $result->token->expires_at !== null
            ? CarbonImmutable::instance($result->token->expires_at)
            : CarbonImmutable::now()->addSeconds($lifetimeInSeconds);

        return new IssuedToken(
            accessToken: $result->accessToken,
            tokenType: self::TOKEN_TYPE,
            expiresIn: $lifetimeInSeconds,
            expiresAt: $expiresAt,
        );
    }
}
