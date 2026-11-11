<?php

namespace App\Domain\Claims\ValueObjects;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Shared\ValueObjects\Money;

/**
 * How many claims are in each status and what they add up to.
 */
final readonly class ClaimStatistics
{
    /**
     * @param  array<string, int>  $counts  Number of claims keyed by status value.
     * @param  array<string, Money>  $totals  Sum of claim amounts keyed by status value.
     */
    public function __construct(
        private array $counts,
        private array $totals,
    ) {}

    /**
     * Number of claims in the given status.
     */
    public function count(ClaimStatus $status): int
    {
        return $this->counts[$status->value] ?? 0;
    }

    /**
     * Sum of the amounts of claims in the given status.
     */
    public function total(ClaimStatus $status): Money
    {
        return $this->totals[$status->value] ?? Money::zero();
    }

    /**
     * Number of claims in any status.
     */
    public function totalCount(): int
    {
        return array_sum($this->counts);
    }
}
