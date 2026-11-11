<?php

namespace App\Application\DTOs;

use App\Domain\Claims\Models\Claim;
use App\Domain\Policies\ValueObjects\BenefitSummary;
use App\Domain\Shared\Exceptions\DomainException;

/**
 * A claim as a reviewer sees it: the claim itself, the benefit position of
 * its policy, and whether approval is currently possible.
 */
final readonly class ClaimReview
{
    /**
     * @param  Claim  $claim  The claim under review.
     * @param  BenefitSummary  $benefit  Benefit position of the claim's policy.
     * @param  DomainException|null  $approvalObstacle  Why approval is unavailable, or null when it is available.
     */
    public function __construct(
        public Claim $claim,
        public BenefitSummary $benefit,
        public ?DomainException $approvalObstacle,
    ) {}

    /**
     * Whether the claim can be approved right now.
     */
    public function canApprove(): bool
    {
        return $this->approvalObstacle === null;
    }

    /**
     * Whether the claim can be rejected right now. Any pending claim can.
     */
    public function canReject(): bool
    {
        return $this->claim->isPending();
    }
}
