<?php

namespace App\Domain\Claims\Contracts;

use App\Domain\Claims\Models\Claim;
use App\Domain\Claims\ValueObjects\ClaimFilters;
use App\Domain\Claims\ValueObjects\ClaimStatistics;
use App\Domain\Policies\Models\Policy;
use App\Domain\Providers\Models\HealthcareProvider;
use App\Domain\Shared\ValueObjects\Money;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\LazyCollection;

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

    /**
     * One page of the claims matching the filters, in the requested order.
     *
     * @return LengthAwarePaginator<int, Claim>
     */
    public function paginate(ClaimFilters $filters, int $page, int $perPage): LengthAwarePaginator;

    /**
     * Every claim matching the filters, in the requested order, loaded in
     * chunks so that large result sets can be streamed with constant memory.
     *
     * @return LazyCollection<int, Claim>
     */
    public function lazy(ClaimFilters $filters): LazyCollection;

    /**
     * The most recently submitted claims.
     *
     * @return Collection<int, Claim>
     */
    public function latest(int $limit): Collection;

    /**
     * Claim counts and amount totals per status.
     */
    public function statistics(): ClaimStatistics;

    /**
     * Existing claims that look like the same claim: same member, same
     * provider (name compared without regard to case or spacing), same
     * treatment date and same amount. Newest first.
     *
     * @param  int|null  $excludeClaimId  A claim to leave out, e.g. the one being viewed.
     * @return Collection<int, Claim>
     */
    public function findPossibleDuplicates(
        int $memberId,
        string $providerName,
        CarbonInterface $treatmentDate,
        Money $amount,
        ?int $excludeClaimId = null,
        int $limit = 5,
    ): Collection;
}
