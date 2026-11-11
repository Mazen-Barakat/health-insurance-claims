<?php

namespace App\Domain\Policies\Contracts;

use App\Domain\Policies\Models\Policy;
use App\Domain\Policies\ValueObjects\BenefitSummary;
use Carbon\CarbonInterface;

/**
 * Access to policies and their benefit position.
 */
interface PolicyRepository
{
    /**
     * The member's policy whose coverage dates include the given day, both
     * boundaries included, or null when the day is not covered.
     */
    public function findCovering(int $memberId, CarbonInterface $date): ?Policy;

    /**
     * The benefit position of a policy, computed from its claims as they are
     * stored right now.
     */
    public function benefitSummary(Policy $policy): BenefitSummary;
}
