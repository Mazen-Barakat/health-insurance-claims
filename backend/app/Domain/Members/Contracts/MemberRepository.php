<?php

namespace App\Domain\Members\Contracts;

use App\Domain\Members\Models\Member;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Read access to members.
 */
interface MemberRepository
{
    /**
     * All members ordered by member number, each with their policies and the
     * claim totals needed to compute remaining benefit.
     *
     * @param  string|null  $search  Optional text matched against name and member number.
     * @return Collection<int, Member>
     */
    public function allWithPolicies(?string $search = null): Collection;

    /**
     * One member with their policies and claim totals.
     *
     * @throws ModelNotFoundException When no member has the given id.
     */
    public function getWithPolicies(int $id): Member;

    /**
     * Number of members.
     */
    public function count(): int;

    /**
     * Number of members who have a policy covering the given day.
     */
    public function countCoveredOn(CarbonInterface $date): int;
}
