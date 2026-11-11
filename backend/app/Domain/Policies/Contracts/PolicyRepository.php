<?php

namespace App\Domain\Policies\Contracts;

use App\Domain\Policies\Models\Policy;
use App\Domain\Policies\ValueObjects\BenefitSummary;

/**
 * Access to policies and their benefit position.
 */
interface PolicyRepository
{
    /**
     * The benefit position of a policy, computed from its claims as they are
     * stored right now.
     */
    public function benefitSummary(Policy $policy): BenefitSummary;
}
