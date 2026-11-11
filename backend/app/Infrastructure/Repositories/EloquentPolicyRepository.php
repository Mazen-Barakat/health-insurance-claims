<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Policies\Contracts\PolicyRepository;
use App\Domain\Policies\Models\Policy;
use App\Domain\Policies\ValueObjects\BenefitSummary;
use App\Domain\Shared\ValueObjects\Money;
use Carbon\CarbonInterface;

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
        // Totals are summed by the database on DECIMAL columns and returned as
        // strings, so no floating point value is ever involved.
        $totals = $policy->claims()
            ->toBase()
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status = ? THEN amount END), 0) AS approved_total, '
                .'COALESCE(SUM(CASE WHEN status = ? THEN amount END), 0) AS pending_total',
                [ClaimStatus::Approved->value, ClaimStatus::Pending->value],
            )
            ->first();

        return new BenefitSummary(
            Money::of($policy->annual_limit),
            Money::of((string) $totals->approved_total),
            Money::of((string) $totals->pending_total),
        );
    }
}
