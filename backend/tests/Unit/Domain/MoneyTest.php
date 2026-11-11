<?php

namespace Tests\Unit\Domain;

use App\Domain\Shared\ValueObjects\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Exact decimal arithmetic for monetary amounts.
 */
class MoneyTest extends TestCase
{
    public function test_it_normalises_amounts_to_two_decimal_places(): void
    {
        $this->assertSame('100.00', Money::of('100')->toString());
        $this->assertSame('100.50', Money::of('100.5')->toString());
        $this->assertSame('100.55', Money::of('100.55')->toString());
        $this->assertSame('7.00', Money::of(7)->toString());
        $this->assertSame('0.00', Money::zero()->toString());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidAmounts(): array
    {
        return [
            'three decimals' => ['10.123'],
            'scientific notation' => ['1e3'],
            'thousands separator' => ['1,000.00'],
            'letters' => ['abc'],
            'empty' => [''],
            'trailing dot' => ['10.'],
            'leading dot' => ['.5'],
            'plus sign' => ['+5'],
        ];
    }

    #[DataProvider('invalidAmounts')]
    public function test_it_refuses_values_that_are_not_plain_two_decimal_numbers(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::of($value);
    }

    public function test_it_adds_and_subtracts_without_floating_point_error(): void
    {
        // 0.1 + 0.2 is 0.30000000000000004 with floats.
        $this->assertSame('0.30', Money::of('0.10')->add(Money::of('0.20'))->toString());
        $this->assertSame('4000.00', Money::of('10000')->subtract(Money::of('6000'))->toString());
        $this->assertSame('-1000.00', Money::of('4000')->subtract(Money::of('5000'))->toString());
    }

    public function test_it_handles_the_largest_storable_amount_exactly(): void
    {
        $max = Money::of('9999999999.99');

        $this->assertSame('9999999999.98', $max->subtract(Money::of('0.01'))->toString());
        $this->assertSame('19999999999.98', $max->add($max)->toString());
    }

    public function test_it_compares_amounts(): void
    {
        $small = Money::of('99.99');
        $large = Money::of('100.00');

        $this->assertTrue($large->isGreaterThan($small));
        $this->assertFalse($small->isGreaterThan($large));
        $this->assertTrue($small->isLessThan($large));
        $this->assertTrue($large->equals(Money::of('100')));
        $this->assertFalse($large->isGreaterThan(Money::of('100')));
        $this->assertSame(-1, $small->compare($large));
    }

    public function test_it_reports_sign(): void
    {
        $this->assertTrue(Money::of('0.01')->isPositive());
        $this->assertFalse(Money::zero()->isPositive());
        $this->assertTrue(Money::zero()->isZero());
        $this->assertTrue(Money::of('-0.01')->isNegative());
        $this->assertTrue(Money::of('-0')->isZero());
    }

    public function test_it_calculates_a_percentage_of_a_total(): void
    {
        $this->assertSame(60.0, Money::of('6000')->percentageOf(Money::of('10000')));
        $this->assertSame(33.33, Money::of('1')->percentageOf(Money::of('3')));
        $this->assertSame(0.0, Money::of('5')->percentageOf(Money::zero()));
    }

    public function test_it_is_immutable(): void
    {
        $original = Money::of('10.00');
        $original->add(Money::of('5.00'));

        $this->assertSame('10.00', $original->toString());
    }

    public function test_it_serialises_as_a_string(): void
    {
        $this->assertSame('"1250.50"', json_encode(Money::of('1250.5')));
        $this->assertSame('1250.50', (string) Money::of('1250.5'));
    }
}
