<?php

namespace App\Domain\Shared\ValueObjects;

use InvalidArgumentException;
use JsonSerializable;
use Stringable;

/**
 * An exact monetary amount with two fraction digits.
 *
 * Amounts are held as decimal strings and all arithmetic uses bcmath, so no
 * binary floating point rounding can ever affect a benefit calculation.
 * Instances are immutable; every operation returns a new object.
 */
final class Money implements JsonSerializable, Stringable
{
    /**
     * Number of fraction digits kept for every amount.
     */
    public const SCALE = 2;

    /**
     * Accepted input: optional sign, digits, and at most two fraction digits.
     */
    private const PATTERN = '/^-?\d+(\.\d{1,2})?$/';

    /**
     * @param  string  $amount  Normalised decimal string, e.g. "1250.00".
     */
    private function __construct(private readonly string $amount) {}

    /**
     * Create an amount from a decimal string or integer.
     *
     * Input with more than two fraction digits is refused rather than rounded,
     * because silently changing a monetary value is never acceptable.
     *
     * @throws InvalidArgumentException When the value is not a plain decimal number.
     */
    public static function of(string|int $amount): self
    {
        $value = trim((string) $amount);

        if (preg_match(self::PATTERN, $value) !== 1) {
            throw new InvalidArgumentException(
                sprintf('"%s" is not a valid monetary amount with at most %d decimal places.', $value, self::SCALE)
            );
        }

        return new self(bcadd($value, '0', self::SCALE));
    }

    /**
     * The amount zero.
     */
    public static function zero(): self
    {
        return new self('0.00');
    }

    /**
     * Sum of this amount and another.
     */
    public function add(self $other): self
    {
        return new self(bcadd($this->amount, $other->amount, self::SCALE));
    }

    /**
     * This amount minus another. The result may be negative.
     */
    public function subtract(self $other): self
    {
        return new self(bcsub($this->amount, $other->amount, self::SCALE));
    }

    /**
     * Three-way comparison: -1, 0 or 1 when this amount is less than,
     * equal to, or greater than the other.
     */
    public function compare(self $other): int
    {
        return bccomp($this->amount, $other->amount, self::SCALE);
    }

    /**
     * Whether both amounts are equal.
     */
    public function equals(self $other): bool
    {
        return $this->compare($other) === 0;
    }

    /**
     * Whether this amount is strictly greater than the other.
     */
    public function isGreaterThan(self $other): bool
    {
        return $this->compare($other) === 1;
    }

    /**
     * Whether this amount is strictly less than the other.
     */
    public function isLessThan(self $other): bool
    {
        return $this->compare($other) === -1;
    }

    /**
     * Whether this amount is strictly greater than zero.
     */
    public function isPositive(): bool
    {
        return bccomp($this->amount, '0', self::SCALE) === 1;
    }

    /**
     * Whether this amount is strictly less than zero.
     */
    public function isNegative(): bool
    {
        return bccomp($this->amount, '0', self::SCALE) === -1;
    }

    /**
     * Whether this amount is exactly zero.
     */
    public function isZero(): bool
    {
        return bccomp($this->amount, '0', self::SCALE) === 0;
    }

    /**
     * This amount as a percentage of a total, rounded down to two decimals.
     * Returns 0.0 when the total is zero. For display only.
     */
    public function percentageOf(self $total): float
    {
        if ($total->isZero()) {
            return 0.0;
        }

        return (float) bcdiv(bcmul($this->amount, '100', self::SCALE), $total->amount, self::SCALE);
    }

    /**
     * The amount as a decimal string with exactly two fraction digits.
     */
    public function toString(): string
    {
        return $this->amount;
    }

    /**
     * {@inheritDoc}
     */
    public function __toString(): string
    {
        return $this->amount;
    }

    /**
     * Serialise as a string so JSON consumers never parse money as a float.
     */
    public function jsonSerialize(): string
    {
        return $this->amount;
    }
}
