<?php

namespace App\Domain\Policies\ValueObjects;

use App\Domain\Shared\ValueObjects\Money;

/**
 * The benefit position of one policy at a point in time.
 *
 * Remaining benefit is the annual limit minus the total of approved claims.
 * Pending and rejected claims do not reduce it; the pending total is carried
 * only so reviewers can see how much is still awaiting a decision.
 */
final readonly class BenefitSummary
{
    /**
     * @param  Money  $annualLimit  Maximum reimbursable in the coverage period.
     * @param  Money  $approvedTotal  Sum of all approved claims on the policy.
     * @param  Money  $pendingTotal  Sum of all claims still awaiting a decision.
     */
    public function __construct(
        public Money $annualLimit,
        public Money $approvedTotal,
        public Money $pendingTotal,
    ) {}

    /**
     * Benefit still available: annual limit minus approved claims.
     */
    public function remaining(): Money
    {
        return $this->annualLimit->subtract($this->approvedTotal);
    }

    /**
     * Whether a claim of the given amount can be approved without the
     * approved total exceeding the annual limit. An amount exactly equal
     * to the remaining benefit is covered.
     */
    public function canCover(Money $amount): bool
    {
        return ! $amount->isGreaterThan($this->remaining());
    }

    /**
     * Share of the annual limit already used, from 0 to 100. For display only.
     */
    public function usedPercentage(): float
    {
        return $this->approvedTotal->percentageOf($this->annualLimit);
    }
}
