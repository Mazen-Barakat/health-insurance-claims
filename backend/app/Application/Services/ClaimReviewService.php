<?php

namespace App\Application\Services;

use App\Application\DTOs\ClaimReview;
use App\Domain\Claims\Contracts\ClaimRepository;
use App\Domain\Claims\Models\Claim;
use App\Domain\Claims\Services\ApprovalPolicy;
use App\Domain\Policies\Contracts\PolicyRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Prepares a claim for a reviewer: adds the benefit position of its policy
 * and explains whether, and why not, approval is available.
 */
final class ClaimReviewService
{
    /**
     * @param  ClaimRepository  $claims  Source of claims.
     * @param  PolicyRepository  $policies  Source of benefit positions.
     * @param  ApprovalPolicy  $approvalPolicy  The rule deciding whether approval is possible.
     */
    public function __construct(
        private readonly ClaimRepository $claims,
        private readonly PolicyRepository $policies,
        private readonly ApprovalPolicy $approvalPolicy,
    ) {}

    /**
     * The review view of a claim by id.
     *
     * @throws ModelNotFoundException When the claim does not exist.
     */
    public function get(int $claimId): ClaimReview
    {
        return $this->describe($this->claims->getById($claimId));
    }

    /**
     * The review view of an already loaded claim.
     */
    public function describe(Claim $claim): ClaimReview
    {
        $benefit = $this->policies->benefitSummary($claim->policy);

        return new ClaimReview($claim, $benefit, $this->approvalPolicy->obstacle($claim, $benefit));
    }
}
