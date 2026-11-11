<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Members\Contracts\MemberRepository;
use App\Domain\Members\Models\Member;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Eloquent implementation of the member repository.
 */
final class EloquentMemberRepository implements MemberRepository
{
    /**
     * {@inheritDoc}
     */
    public function allWithPolicies(?string $search = null): Collection
    {
        $term = trim((string) $search);

        return $this->withPolicies()
            ->when($term !== '', function (Builder $query) use ($term): void {
                $like = '%'.addcslashes($term, '%_\\').'%';

                $query->where(function (Builder $query) use ($like): void {
                    $query->where('member_number', 'like', $like)
                        ->orWhere('full_name', 'like', $like);
                });
            })
            ->orderBy('member_number')
            ->get();
    }

    /**
     * {@inheritDoc}
     */
    public function getWithPolicies(int $id): Member
    {
        return $this->withPolicies()->findOrFail($id);
    }

    /**
     * {@inheritDoc}
     */
    public function count(): int
    {
        return Member::query()->count();
    }

    /**
     * {@inheritDoc}
     */
    public function countCoveredOn(CarbonInterface $date): int
    {
        return Member::query()
            ->whereHas('policies', fn (Builder $policies) => $policies->covering($date))
            ->count();
    }

    /**
     * Members with policies (newest first) and per-policy claim totals,
     * loaded in a fixed number of queries regardless of how many members exist.
     *
     * @return Builder<Member>
     */
    private function withPolicies(): Builder
    {
        return Member::query()->with([
            'policies' => fn (HasMany $policies) => $policies->withClaimTotals()->orderByDesc('coverage_start'),
        ]);
    }
}
