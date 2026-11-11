<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Models\Claim;
use App\Domain\Policies\Contracts\PolicyRepository;
use App\Domain\Policies\Models\Policy;
use App\Domain\Policies\ValueObjects\BenefitSummary;
use App\Domain\Shared\ValueObjects\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Eloquent implementation of the policy repository.
 */
final class EloquentPolicyRepository implements PolicyRepository
{
    /**
     * {@inheritDoc}
     */
    public function findCovering(int $memberId, CarbonInterface $date): ?Policy
    {
        return Policy::query()
            ->where('member_id', $memberId)
            ->covering($date)
            ->orderByDesc('coverage_start')
            ->first();
    }

    /**
     * {@inheritDoc}
     */
    public function benefitSummary(Policy $policy): BenefitSummary
    {
        return $this->summarise($policy, locking: false);
    }

    /**
     * {@inheritDoc}
     */
    public function lockForClaim(int $claimId): Policy
    {
        // A claim never moves to another policy, so its policy_id can be read
        // without a lock. It is only used to know which policy row to lock.
        $policyId = Claim::query()->whereKey($claimId)->value('policy_id');

        if ($policyId === null) {
            throw (new ModelNotFoundException)->setModel(Claim::class, [$claimId]);
        }

        // SELECT ... FOR UPDATE: blocks until any other transaction holding
        // this policy's lock has committed or rolled back.
        return Policy::withTrashed()->lockForUpdate()->findOrFail($policyId);
    }

    /**
     * {@inheritDoc}
     */
    public function lockedBenefitSummary(Policy $policy): BenefitSummary
    {
        return $this->summarise($policy, locking: true);
    }

    /**
     * Sum the policy's approved and pending claims.
     *
     * Totals are summed by the database on DECIMAL columns and returned as
     * strings, so no floating point value is ever involved.
     *
     * With $locking the query is a locking read. Under MySQL's default
     * REPEATABLE READ isolation a plain SELECT answers from the transaction's
     * snapshot, which may predate an approval that committed while this
     * transaction was waiting for the policy lock. A locking read always sees
     * the latest committed rows, so the total can never be stale.
     */
    private function summarise(Policy $policy, bool $locking): BenefitSummary
    {
        $totals = Claim::query()
            ->toBase()
            ->where('policy_id', $policy->id)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status = ? THEN amount END), 0) AS approved_total, '
                .'COALESCE(SUM(CASE WHEN status = ? THEN amount END), 0) AS pending_total',
                [ClaimStatus::Approved->value, ClaimStatus::Pending->value],
            )
            ->when($locking, fn ($query) => $query->lockForUpdate())
            ->first();

        return new BenefitSummary(
            Money::of($policy->annual_limit),
            Money::of((string) $totals->approved_total),
            Money::of((string) $totals->pending_total),
        );
    }
}
