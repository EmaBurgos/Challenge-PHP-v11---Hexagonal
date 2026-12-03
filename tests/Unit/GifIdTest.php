<?php

declare(strict_types=1);

namespace Tests\Unit;

use Domain\Gif\ValueObject\GifId;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Value Object GifId (dominio puro).
 */
final class GifIdTest extends TestCase
{
    public function test_accepts_an_alphanumeric_giphy_id(): void
    {
        self::assertSame('xT4uQulxzV39haRFjG', (new GifId('xT4uQulxzV39haRFjG'))->value);
    }

    public function test_trims_surrounding_spaces(): void
    {
        self::assertSame('abc123', (new GifId('  abc123 '))->value);
    }

    #[DataProvider('invalidIds')]
    public function test_rejects_invalid_ids(string $invalid): void
    {
        $this->expectException(InvalidArgumentException::class);

        new GifId($invalid);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidIds(): array
    {
        return [
            'empty' => [''],
            'only spaces' => ['   '],
            'with dashes' => ['id-que-no-existe-000000'],
            'with spaces inside' => ['abc 123'],
            'with slash' => ['abc/123'],
            'too long' => [str_repeat('a', GifId::MAX_LENGTH + 1)],
        ];
    }
}
