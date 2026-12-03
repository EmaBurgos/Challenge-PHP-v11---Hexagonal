<?php

declare(strict_types=1);

namespace Tests\Unit;

use Domain\Shared\ValueObject\Pagination;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * Value Object Pagination (dominio puro).
 */
final class PaginationTest extends TestCase
{
    public function test_applies_defaults_when_values_are_missing(): void
    {
        $pagination = Pagination::from(null, null);

        self::assertSame(25, $pagination->limit);
        self::assertSame(0, $pagination->offset);
    }

    #[TestWith([1, 0])]
    #[TestWith([50, 4999])]
    public function test_accepts_values_within_the_limits(int $limit, int $offset): void
    {
        $pagination = new Pagination($limit, $offset);

        self::assertSame($limit, $pagination->limit);
        self::assertSame($offset, $pagination->offset);
    }

    #[TestWith([0, 0])]
    #[TestWith([51, 0])]
    #[TestWith([10, -1])]
    #[TestWith([10, 5000])]
    public function test_rejects_values_out_of_range(int $limit, int $offset): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Pagination($limit, $offset);
    }
}
