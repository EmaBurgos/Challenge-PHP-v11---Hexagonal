<?php

declare(strict_types=1);

namespace Tests\Unit;

use Domain\User\ValueObject\UserId;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * Value Object UserId (dominio puro).
 */
final class UserIdTest extends TestCase
{
    public function test_accepts_a_positive_integer(): void
    {
        self::assertSame(7, (new UserId(7))->value);
    }

    #[TestWith([0])]
    #[TestWith([-1])]
    public function test_rejects_non_positive_values(int $invalid): void
    {
        $this->expectException(InvalidArgumentException::class);

        new UserId($invalid);
    }

    public function test_equality_is_based_on_the_value(): void
    {
        self::assertTrue((new UserId(1))->equals(new UserId(1)));
        self::assertFalse((new UserId(1))->equals(new UserId(2)));
    }
}
