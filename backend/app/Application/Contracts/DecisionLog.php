<?php

namespace App\Application\Contracts;

use App\Domain\Claims\Models\Claim;
use App\Domain\Policies\ValueObjects\BenefitSummary;
use App\Domain\Shared\Exceptions\DomainException;

/**
 * Records every review decision, so what happened to a claim and to its
 * policy's benefit can be reconstructed later.
 *
 * Successful decisions are recorded only after they are committed.
 */
interface DecisionLog
{
    /**
     * A claim was approved. `$before` is the policy's benefit position at the
     * moment of approval, read under the policy lock.
     */
    public function approved(Claim $claim, BenefitSummary $before): void;

    /**
     * A claim was rejected with a reason.
     */
    public function rejected(Claim $claim): void;

    /**
     * A decision was refused by a business rule, for example insufficient
     * benefit or a claim that was already decided.
     *
     * @param  'approve'|'reject'  $action
     */
    public function refused(int $claimId, string $action, DomainException $reason): void;
}
