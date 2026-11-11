<?php

namespace App\Domain\Claims\Contracts;

use App\Domain\Claims\Models\Claim;
use App\Domain\Policies\Models\Policy;
use App\Domain\Providers\Models\HealthcareProvider;
use App\Domain\Shared\ValueObjects\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Persistence of claims.
 */
interface ClaimRepository
{
    /**
     * Store a new claim. Every new claim starts as Pending.
     *
     * @return Claim The stored claim with its policy, member and provider loaded.
     */
    public function createPending(
        Policy $policy,
        HealthcareProvider $provider,
        CarbonInterface $treatmentDate,
        Money $amount,
    ): Claim;

    /**
     * One claim with its policy, member and provider loaded.
     *
     * @throws ModelNotFoundException When no claim has the given id.
     */
    public function getById(int $id): Claim;

    /**
     * One claim, read with an exclusive row lock so its status cannot change
     * until the surrounding transaction ends. Must be called inside a
     * transaction, after the claim's policy has been locked.
     *
     * @throws ModelNotFoundException When no claim has the given id.
     */
    public function lockById(int $id): Claim;

    /**
     * Persist changes made to a claim.
     */
    public function save(Claim $claim): void;
}
