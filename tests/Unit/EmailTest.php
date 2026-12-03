<?php

declare(strict_types=1);

namespace Tests\Unit;

use Domain\User\ValueObject\Email;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Value Object Email (dominio puro).
 */
final class EmailTest extends TestCase
{
    public function test_normalizes_the_address(): void
    {
        $email = new Email('  Demo@PHPTest.Local ');

        self::assertSame('demo@phptest.local', $email->value);
    }

    public function test_two_emails_with_the_same_address_are_equal(): void
    {
        self::assertTrue((new Email('demo@phptest.local'))->equals(new Email('DEMO@phptest.local')));
    }

    #[DataProvider('invalidEmails')]
    public function test_rejects_invalid_addresses(string $invalid): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Email($invalid);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidEmails(): array
    {
        return [
            'empty' => [''],
            'without at' => ['demo.phptest.local'],
            'without domain' => ['demo@'],
            'with spaces inside' => ['de mo@phptest.local'],
        ];
    }
}
