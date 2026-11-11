<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Claims\Contracts\ClaimRepository;
use App\Domain\Claims\Enums\ClaimSort;
use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Models\Claim;
use App\Domain\Claims\ValueObjects\ClaimFilters;
use App\Domain\Claims\ValueObjects\ClaimStatistics;
use App\Domain\Policies\Models\Policy;
use App\Domain\Providers\Models\HealthcareProvider;
use App\Domain\Shared\ValueObjects\Money;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\LazyCollection;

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
     * Rows fetched per round trip when streaming a result set.
     */
    private const CHUNK_SIZE = 500;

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

    /**
     * {@inheritDoc}
     */
    public function paginate(ClaimFilters $filters, int $page, int $perPage): LengthAwarePaginator
    {
        return $this->filtered($filters)->paginate(perPage: $perPage, page: $page);
    }

    /**
     * {@inheritDoc}
     */
    public function lazy(ClaimFilters $filters): LazyCollection
    {
        return $this->filtered($filters)->lazy(self::CHUNK_SIZE);
    }

    /**
     * {@inheritDoc}
     */
    public function latest(int $limit): Collection
    {
        return Claim::query()
            ->with(self::RELATIONS)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * {@inheritDoc}
     */
    public function statistics(): ClaimStatistics
    {
        $rows = Claim::query()
            ->toBase()
            ->selectRaw('status, COUNT(*) AS claim_count, COALESCE(SUM(amount), 0) AS amount_total')
            ->groupBy('status')
            ->get();

        return new ClaimStatistics(
            $rows->mapWithKeys(fn (object $row): array => [$row->status => (int) $row->claim_count])->all(),
            $rows->mapWithKeys(fn (object $row): array => [$row->status => Money::of((string) $row->amount_total)])->all(),
        );
    }

    /**
     * {@inheritDoc}
     */
    public function findPossibleDuplicates(
        int $memberId,
        string $providerName,
        CarbonInterface $treatmentDate,
        Money $amount,
        ?int $excludeClaimId = null,
        int $limit = 5,
    ): Collection {
        return Claim::query()
            ->select('claims.*')
            ->join('policies', 'policies.id', '=', 'claims.policy_id')
            ->join('healthcare_providers', 'healthcare_providers.id', '=', 'claims.healthcare_provider_id')
            ->with(self::RELATIONS)
            ->where('policies.member_id', $memberId)
            // The column's case-insensitive collation makes this ignore letter case.
            ->where('healthcare_providers.name', HealthcareProvider::normaliseName($providerName))
            ->whereDate('claims.treatment_date', $treatmentDate->toDateString())
            ->where('claims.amount', $amount->toString())
            ->when($excludeClaimId !== null, fn (Builder $query) => $query->whereKeyNot($excludeClaimId))
            ->orderByDesc('claims.created_at')
            ->orderByDesc('claims.id')
            ->limit($limit)
            ->get();
    }

    /**
     * Claims matching the filters, joined to their member so the list can be
     * searched and ordered by member number, in a deterministic order.
     *
     * @return Builder<Claim>
     */
    private function filtered(ClaimFilters $filters): Builder
    {
        $direction = $filters->descending ? 'desc' : 'asc';

        return Claim::query()
            ->select('claims.*')
            ->join('policies', 'policies.id', '=', 'claims.policy_id')
            ->join('members', 'members.id', '=', 'policies.member_id')
            ->with(self::RELATIONS)
            ->when($filters->memberNumber !== null, function (Builder $query) use ($filters): void {
                // Escape LIKE wildcards so the search text is matched literally.
                $query->where(
                    'members.member_number',
                    'like',
                    '%'.addcslashes((string) $filters->memberNumber, '%_\\').'%',
                );
            })
            ->when($filters->memberId !== null, fn (Builder $query) => $query->where('members.id', $filters->memberId))
            ->when($filters->status !== null, fn (Builder $query) => $query->where('claims.status', $filters->status->value))
            ->orderBy($this->sortColumn($filters->sort), $direction)
            // Tie-breaker: without it, rows with equal sort values could move
            // between pages from one request to the next.
            ->orderBy('claims.id', $direction);
    }

    /**
     * The database column behind a sort key.
     */
    private function sortColumn(ClaimSort $sort): string
    {
        return match ($sort) {
            ClaimSort::SubmittedAt => 'claims.created_at',
            ClaimSort::TreatmentDate => 'claims.treatment_date',
            ClaimSort::Amount => 'claims.amount',
            ClaimSort::Status => 'claims.status',
            ClaimSort::MemberNumber => 'members.member_number',
        };
    }
}
