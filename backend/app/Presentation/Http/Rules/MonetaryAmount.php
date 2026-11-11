<?php

namespace App\Presentation\Http\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validates a requested reimbursement amount: a plain decimal number,
 * greater than zero, with at most two decimal places, that fits the
 * DECIMAL(12,2) column (at most 9,999,999,999.99).
 *
 * The value is checked as text. It is never converted to a float, so
 * "100.005" is refused instead of being rounded to something acceptable.
 */
final class MonetaryAmount implements ValidationRule
{
    /**
     * Largest amount the database column can hold.
     */
    public const MAX = '9999999999.99';

    /**
     * Run the validation rule.
     *
     * @param  Closure(string): mixed  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            $fail('The amount must be a number.');

            return;
        }

        $text = is_string($value) ? trim($value) : (string) $value;

        // Plain decimal notation only: no exponent, separators or currency symbols.
        if (preg_match('/^-?\d+(\.\d+)?$/', $text) !== 1) {
            $fail('The amount must be a number.');

            return;
        }

        $fraction = str_contains($text, '.') ? substr($text, strpos($text, '.') + 1) : '';

        if (strlen($fraction) > 2) {
            $fail('The amount cannot have more than two decimal places.');

            return;
        }

        if (bccomp($text, '0', 2) !== 1) {
            $fail('The amount must be greater than zero.');

            return;
        }

        if (bccomp($text, self::MAX, 2) === 1) {
            $fail('The amount cannot exceed 9,999,999,999.99.');
        }
    }
}
