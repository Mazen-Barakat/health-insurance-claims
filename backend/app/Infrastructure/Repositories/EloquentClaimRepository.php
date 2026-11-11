<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Claims\Contracts\ClaimRepository;
use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Models\Claim;
use App\Domain\Policies\Models\Policy;
use App\Domain\Providers\Models\HealthcareProvider;
use App\Domain\Shared\ValueObjects\Money;
use Carbon\CarbonInterface;

/**
 * Eloquent implementation of the claim repository.
 */
final class EloquentClaimRepository implements ClaimRepository
{
    /**
     * Relations every returned claim carries, so presenting a claim never
     * triggers additional queries.
     *
     * @var list<string>
     */
    private const RELATIONS = ['policy.member', 'provider'];

    /**
     * {@inheritDoc}
     */
    public function createPending(
        Policy $policy,
        HealthcareProvider $provider,
        CarbonInterface $treatmentDate,
        Money $amount,
    ): Claim {
        $claim = Claim::query()->create([
            'policy_id' => $policy->id,
            'healthcare_provider_id' => $provider->id,
            'treatment_date' => $treatmentDate->toDateString(),
            'amount' => $amount->toString(),
            'status' => ClaimStatus::Pending,
        ]);

        return $claim->load(self::RELATIONS);
    }

    /**
     * {@inheritDoc}
     */
    public function getById(int $id): Claim
    {
        return Claim::query()->with(self::RELATIONS)->findOrFail($id);
    }

    /**
     * {@inheritDoc}
     */
    public function lockById(int $id): Claim
    {
        // SELECT ... FOR UPDATE is a locking read: it returns the latest
        // committed row, not the transaction's snapshot.
        return Claim::query()->with(self::RELATIONS)->lockForUpdate()->findOrFail($id);
    }

    /**
     * {@inheritDoc}
     */
    public function save(Claim $claim): void
    {
        $claim->save();
    }
}
