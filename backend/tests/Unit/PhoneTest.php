<?php

namespace Tests\Unit;

use App\Support\Phone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    #[DataProvider('normalizedPhones')]
    public function test_normalize_returns_canonical_number(string $input, string $expected): void
    {
        $this->assertSame($expected, Phone::normalize($input));
    }

    public function test_equivalent_formats_normalize_to_the_same_russian_number(): void
    {
        $canonical = '+79991234567';

        $this->assertSame($canonical, Phone::normalize('+7 (999) 123-45-67'));
        $this->assertSame($canonical, Phone::normalize('8 (999) 123-45-67'));
        $this->assertSame($canonical, Phone::normalize('79991234567'));
        $this->assertSame($canonical, Phone::normalize('89991234567'));
        $this->assertSame($canonical, Phone::normalize('9991234567'));
        $this->assertTrue(Phone::isValid('89991234567'));
    }

    public function test_foreign_numbers_are_rejected(): void
    {
        $this->assertFalse(Phone::isValid('+992900000001'));
        $this->assertFalse(Phone::isValid('992900000001'));
        $this->assertFalse(Phone::isValid('+15551234567'));
        $this->assertFalse(Phone::isValid('+44 20 7946 0958'));
        $this->assertNotSame('+79929000000', Phone::normalize('+992900000001'));
    }

    public function test_invalid_numbers_are_rejected(): void
    {
        $this->assertFalse(Phone::isValid(''));
        $this->assertFalse(Phone::isValid('abcdef'));
        $this->assertFalse(Phone::isValid('+7 (999) 123'));
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function normalizedPhones(): array
    {
        return [
            'masked russian' => ['+7 (999) 123-45-67', '+79991234567'],
            'russian with 8' => ['8 999 123 45 67', '+79991234567'],
            'plain russian' => ['+79991234567', '+79991234567'],
            'eight prefix' => ['89991234567', '+79991234567'],
        ];
    }
}
