<?php

namespace App\Domain\Claims\Services;

use App\Domain\Claims\Exceptions\ClaimAlreadyDecidedException;
use App\Domain\Claims\Exceptions\InsufficientBenefitException;
use App\Domain\Claims\Models\Claim;
use App\Domain\Policies\ValueObjects\BenefitSummary;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Shared\ValueObjects\Money;

/**
 * The single definition of when a claim may be approved.
 *
 * The same rule answers two questions: "may this approval proceed?" when a
 * reviewer acts, and "why is approval unavailable?" when a claim is shown.
 * Keeping both on one rule guarantees the screen and the action agree.
 */
final class ApprovalPolicy
{
    /**
     * The reason the claim cannot be approved given the policy's benefit
     * position, or null when approval is allowed.
     *
     * A claim is approvable when it is still pending and its amount does not
     * exceed the remaining benefit (an exact match is allowed).
     */
    public function obstacle(Claim $claim, BenefitSummary $benefit): ?DomainException
    {
        if (! $claim->isPending()) {
            return new ClaimAlreadyDecidedException($claim->status, $claim->reviewed_at);
        }

        $requested = Money::of($claim->amount);

        if (! $benefit->canCover($requested)) {
            return new InsufficientBenefitException($requested, $benefit);
        }

        return null;
    }

    /**
     * Throw the obstacle, if there is one.
     *
     * @throws ClaimAlreadyDecidedException When the claim is already approved or rejected.
     * @throws InsufficientBenefitException When the amount exceeds the remaining benefit.
     */
    public function assertApprovable(Claim $claim, BenefitSummary $benefit): void
    {
        $obstacle = $this->obstacle($claim, $benefit);

        if ($obstacle !== null) {
            throw $obstacle;
        }
    }
}
