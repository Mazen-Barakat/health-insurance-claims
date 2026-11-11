<?php

namespace App\Application\DTOs;

use App\Domain\Policies\Enums\CoverageState;
use App\Domain\Policies\Models\Policy;
use App\Domain\Policies\ValueObjects\BenefitSummary;

/**
 * A policy together with its benefit position and coverage state today.
 */
final readonly class PolicyCoverage
{
    /**
     * @param  Policy  $policy  The policy being described.
     * @param  BenefitSummary  $benefit  Limit, approved total and remaining benefit.
     * @param  CoverageState  $state  Whether the policy is active, expired or upcoming today.
     */
    public function __construct(
        public Policy $policy,
        public BenefitSummary $benefit,
        public CoverageState $state,
    ) {}

    /**
     * Whether today falls within the policy's coverage dates.
     */
    public function isActive(): bool
    {
        return $this->state === CoverageState::Active;
    }
}
