<?php

namespace App\Application\Actions;

use App\Application\Contracts\BusinessCalendar;
use App\Application\Contracts\TransactionManager;
use App\Domain\Claims\Contracts\ClaimRepository;
use App\Domain\Claims\Exceptions\ClaimAlreadyDecidedException;
use App\Domain\Claims\Models\Claim;
use App\Domain\Policies\Contracts\PolicyRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Use case: reject a pending claim with a reason.
 *
 * Rejection does not change the remaining benefit, but it takes the same
 * locks in the same order as approval (policy, then claim). That makes a
 * simultaneous approval and rejection of one claim resolve to exactly one
 * decision, and rules out deadlocks between the two use cases.
 */
final class RejectClaim
{
    /**
     * @param  ClaimRepository  $claims  Reads and stores the claim.
     * @param  PolicyRepository  $policies  Locks the claim's policy.
     * @param  BusinessCalendar  $calendar  Supplies the decision timestamp.
     * @param  TransactionManager  $transactions  Runs the decision atomically.
     */
    public function __construct(
        private readonly ClaimRepository $claims,
        private readonly PolicyRepository $policies,
        private readonly BusinessCalendar $calendar,
        private readonly TransactionManager $transactions,
    ) {}

    /**
     * Reject the claim.
     *
     * @param  string  $reason  Why the claim is rejected. Must not be blank.
     * @return Claim The rejected claim.
     *
     * @throws ModelNotFoundException When the claim does not exist.
     * @throws ClaimAlreadyDecidedException When the claim is already approved or rejected.
     */
    public function execute(int $claimId, string $reason): Claim
    {
        return $this->transactions->run(function () use ($claimId, $reason): Claim {
            $this->policies->lockForClaim($claimId);
            $claim = $this->claims->lockById($claimId);

            $claim->reject($reason, $this->calendar->now());
            $this->claims->save($claim);

            return $claim;
        });
    }
}
