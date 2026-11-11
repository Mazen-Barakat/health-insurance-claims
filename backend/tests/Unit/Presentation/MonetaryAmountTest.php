<?php

namespace Tests\Unit\Presentation;

use App\Presentation\Http\Rules\MonetaryAmount;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Amounts must be positive with no more than two decimal places.
 */
class MonetaryAmountTest extends TestCase
{
    /**
     * @return array<string, array{mixed}>
     */
    public static function validAmounts(): array
    {
        return [
            'whole number string' => ['100'],
            'one decimal' => ['100.5'],
            'exactly two decimals' => ['100.55'],
            'smallest amount' => ['0.01'],
            'largest storable amount' => ['9999999999.99'],
            'integer' => [250],
            'float with two decimals' => [250.75],
            'surrounding whitespace' => [' 42.10 '],
            'leading zeros' => ['007.50'],
        ];
    }

    #[DataProvider('validAmounts')]
    public function test_it_accepts(mixed $value): void
    {
        $this->assertNull($this->validate($value));
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function invalidAmounts(): array
    {
        return [
            'zero' => ['0', 'The amount must be greater than zero.'],
            'zero with decimals' => ['0.00', 'The amount must be greater than zero.'],
            'negative' => ['-50', 'The amount must be greater than zero.'],
            'negative with decimals' => ['-0.01', 'The amount must be greater than zero.'],
            'negative integer' => [-5, 'The amount must be greater than zero.'],
            'three decimals' => ['100.123', 'The amount cannot have more than two decimal places.'],
            'three decimals ending in zero' => ['100.100', 'The amount cannot have more than two decimal places.'],
            'float with three decimals' => [100.125, 'The amount cannot have more than two decimal places.'],
            'one cent above the maximum' => ['10000000000.00', 'The amount cannot exceed 9,999,999,999.99.'],
            'extremely large' => ['999999999999999999999999999999', 'The amount cannot exceed 9,999,999,999.99.'],
            'extremely large float' => [1.0E+25, 'The amount must be a number.'],
            'scientific notation' => ['1e3', 'The amount must be a number.'],
            'thousands separator' => ['1,000.00', 'The amount must be a number.'],
            'currency symbol' => ['$100', 'The amount must be a number.'],
            'words' => ['one hundred', 'The amount must be a number.'],
            'trailing dot' => ['100.', 'The amount must be a number.'],
            'hexadecimal' => ['0x1A', 'The amount must be a number.'],
            'array' => [['100'], 'The amount must be a number.'],
            'boolean' => [true, 'The amount must be a number.'],
        ];
    }

    #[DataProvider('invalidAmounts')]
    public function test_it_rejects(mixed $value, string $expectedMessage): void
    {
        $this->assertSame($expectedMessage, $this->validate($value));
    }

    /**
     * Run the rule and return the failure message, or null when it passes.
     */
    private function validate(mixed $value): ?string
    {
        $message = null;

        (new MonetaryAmount)->validate('amount', $value, function (string $failure) use (&$message): void {
            $message = $failure;
        });

        return $message;
    }
}
