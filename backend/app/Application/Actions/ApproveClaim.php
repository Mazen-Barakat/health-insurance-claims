<?php

namespace App\Application\Actions;

use App\Application\Contracts\BusinessCalendar;
use App\Application\Contracts\DecisionLog;
use App\Application\Contracts\TransactionManager;
use App\Domain\Claims\Contracts\ClaimRepository;
use App\Domain\Claims\Exceptions\ClaimAlreadyDecidedException;
use App\Domain\Claims\Exceptions\InsufficientBenefitException;
use App\Domain\Claims\Models\Claim;
use App\Domain\Claims\Services\ApprovalPolicy;
use App\Domain\Policies\Contracts\PolicyRepository;
use App\Domain\Shared\Exceptions\DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Use case: approve a pending claim.
 *
 * Guarantees, even when several reviewers act at the same moment:
 *  - the total of approved claims never exceeds the policy's annual limit;
 *  - an approval reduces the remaining benefit exactly once;
 *  - a claim that is already approved or rejected is never changed.
 *
 * How: everything happens in one transaction that first takes an exclusive
 * lock on the policy row (SELECT ... FOR UPDATE). Reviews of claims on the
 * same policy therefore run one after another. Under that lock the claim is
 * re-read, the approved total is recomputed with a locking read, and only
 * then is the decision made. A second reviewer waits for the first to
 * commit and then sees the updated status and total.
 *
 * Locks are always taken in the same order (policy, then claim), in both
 * approval and rejection, so two reviews can never deadlock each other.
 *
 * Every outcome is recorded in the decision log: approvals after commit,
 * refusals (insufficient benefit, already decided) as they happen.
 */
final class ApproveClaim
{
    /**
     * @param  ClaimRepository  $claims  Reads and stores the claim.
     * @param  PolicyRepository  $policies  Locks the policy and totals its claims.
     * @param  ApprovalPolicy  $approvalPolicy  The rule deciding whether approval is possible.
     * @param  BusinessCalendar  $calendar  Supplies the decision timestamp.
     * @param  TransactionManager  $transactions  Runs the decision atomically.
     * @param  DecisionLog  $decisions  Records the outcome.
     */
    public function __construct(
        private readonly ClaimRepository $claims,
        private readonly PolicyRepository $policies,
        private readonly ApprovalPolicy $approvalPolicy,
        private readonly BusinessCalendar $calendar,
        private readonly TransactionManager $transactions,
        private readonly DecisionLog $decisions,
    ) {}

    /**
     * Approve the claim.
     *
     * @return Claim The approved claim.
     *
     * @throws ModelNotFoundException When the claim does not exist.
     * @throws ClaimAlreadyDecidedException When the claim is already approved or rejected.
     * @throws InsufficientBenefitException When the amount exceeds the remaining benefit.
     */
    public function execute(int $claimId): Claim
    {
        try {
            [$claim, $benefit] = $this->transactions->run(function () use ($claimId): array {
                $policy = $this->policies->lockForClaim($claimId);
                $claim = $this->claims->lockById($claimId);
                $benefit = $this->policies->lockedBenefitSummary($policy);

                $this->approvalPolicy->assertApprovable($claim, $benefit);

                $claim->approve($this->calendar->now());
                $this->claims->save($claim);

                return [$claim, $benefit];
            });
        } catch (DomainException $refusal) {
            $this->decisions->refused($claimId, 'approve', $refusal);

            throw $refusal;
        }

        // Recorded only once the transaction has committed.
        $this->decisions->approved($claim, $benefit);

        return $claim;
    }
}
