<?php

namespace App\Domain\Policies\Contracts;

use App\Domain\Policies\Models\Policy;
use App\Domain\Policies\ValueObjects\BenefitSummary;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;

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
     * stored right now. Suitable for display.
     */
    public function benefitSummary(Policy $policy): BenefitSummary;

    /**
     * Take an exclusive lock on the policy a claim belongs to and return it.
     *
     * The policy row is the mutex for its benefit pool: while one transaction
     * holds this lock, no other review of any claim on the same policy can
     * proceed. Must be called inside a transaction, before locking the claim.
     *
     * @throws ModelNotFoundException When the claim does not exist.
     */
    public function lockForClaim(int $claimId): Policy;

    /**
     * The benefit position of a policy that is locked by the current
     * transaction, read so that it reflects every decision committed so far.
     * Use this, not benefitSummary(), when deciding an approval.
     */
    public function lockedBenefitSummary(Policy $policy): BenefitSummary;
}
