<?php

namespace App\Domain\Claims\Contracts;

use App\Domain\Claims\Models\Claim;
use App\Domain\Policies\Models\Policy;
use App\Domain\Providers\Models\HealthcareProvider;
use App\Domain\Shared\ValueObjects\Money;
use Carbon\CarbonInterface;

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
}
