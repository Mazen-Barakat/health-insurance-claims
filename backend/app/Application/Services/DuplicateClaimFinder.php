<?php

namespace App\Application\Services;

use App\Application\DTOs\SubmitClaimData;
use App\Domain\Claims\Contracts\ClaimRepository;
use App\Domain\Claims\Models\Claim;
use App\Domain\Shared\ValueObjects\Money;
use Illuminate\Database\Eloquent\Collection;

/**
 * Finds claims that may be the same claim entered twice: same member,
 * provider, treatment date and amount.
 *
 * This only informs. A possible duplicate never blocks a submission or a
 * decision, because two identical treatments on the same day can be real;
 * the person submitting or reviewing decides.
 */
final class DuplicateClaimFinder
{
    /**
     * Most possible duplicates reported at once.
     */
    private const LIMIT = 5;

    /**
     * @param  ClaimRepository  $claims  Source of existing claims.
     */
    public function __construct(private readonly ClaimRepository $claims) {}

    /**
     * Existing claims that match a claim about to be submitted.
     *
     * @return Collection<int, Claim>
     */
    public function forSubmission(SubmitClaimData $data): Collection
    {
        return $this->claims->findPossibleDuplicates(
            $data->memberId,
            $data->providerName,
            $data->treatmentDate,
            $data->amount,
            limit: self::LIMIT,
        );
    }

    /**
     * Other claims that match an existing claim.
     *
     * @return Collection<int, Claim>
     */
    public function forClaim(Claim $claim): Collection
    {
        return $this->claims->findPossibleDuplicates(
            $claim->policy->member_id,
            $claim->provider->name,
            $claim->treatment_date,
            Money::of($claim->amount),
            excludeClaimId: $claim->id,
            limit: self::LIMIT,
        );
    }
}
