<?php

namespace Tests\Unit\Application;

use App\Application\Services\ClaimSearchService;
use App\Domain\Claims\Contracts\ClaimRepository;
use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Models\Claim;
use App\Domain\Claims\ValueObjects\ClaimFilters;
use App\Domain\Members\Models\Member;
use App\Domain\Policies\Models\Policy;
use App\Domain\Providers\Models\HealthcareProvider;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\LazyCollection;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Claim search and CSV export, with the repository replaced by a double.
 */
class ClaimSearchServiceTest extends TestCase
{
    public function test_search_passes_filters_and_paging_to_the_repository(): void
    {
        $filters = new ClaimFilters(memberNumber: 'MBR-1', status: ClaimStatus::Pending);
        $page = new LengthAwarePaginator([], 0, 25, 3);

        $claims = Mockery::mock(ClaimRepository::class);
        $claims->shouldReceive('paginate')->once()->with($filters, 3, 25)->andReturn($page);

        $this->assertSame($page, (new ClaimSearchService($claims))->search($filters, 3, 25));
    }

    public function test_export_starts_with_headings_followed_by_one_row_per_claim(): void
    {
        $rows = $this->export([$this->claim(), $this->claim(reason: 'Not covered.')]);

        $this->assertCount(3, $rows);
        $this->assertSame(ClaimSearchService::CSV_HEADINGS, $rows[0]);
        $this->assertSame([
            'CLM-000007', 'MBR-100001', 'Layla Hassan', 'POL-1', 'Cairo Medical Center',
            '2026-03-10', '1250.50', 'Pending', '2026-03-12 08:30:00', '', '',
        ], $rows[1]);
        $this->assertSame('Not covered.', $rows[2][10]);
    }

    public function test_export_of_no_claims_is_only_the_headings(): void
    {
        $this->assertSame([ClaimSearchService::CSV_HEADINGS], $this->export([]));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function formulaLikeValues(): array
    {
        return [
            'equals' => ['=SUM(A1:A9)', "'=SUM(A1:A9)"],
            'plus' => ['+1+1', "'+1+1"],
            'minus' => ['-2+3', "'-2+3"],
            'at' => ['@cmd', "'@cmd"],
            'tab' => ["\t=1", "'\t=1"],
            'ordinary text' => ['Nile Valley Hospital', 'Nile Valley Hospital'],
            'symbol not at the start' => ['A = B', 'A = B'],
        ];
    }

    #[DataProvider('formulaLikeValues')]
    public function test_export_neutralises_cells_a_spreadsheet_would_execute(string $input, string $expected): void
    {
        $rows = $this->export([$this->claim(provider: $input)]);

        $this->assertSame($expected, $rows[1][4]);
    }

    /**
     * Export the given claims and collect all rows.
     *
     * @param  list<Claim>  $claims
     * @return list<list<string>>
     */
    private function export(array $claims): array
    {
        $repository = Mockery::mock(ClaimRepository::class);
        $repository->shouldReceive('lazy')->once()->andReturn(LazyCollection::make($claims));

        return iterator_to_array((new ClaimSearchService($repository))->exportRows(new ClaimFilters), false);
    }

    /**
     * An in-memory pending claim with its relations loaded.
     */
    private function claim(string $provider = 'Cairo Medical Center', ?string $reason = null): Claim
    {
        $member = new Member(['member_number' => 'MBR-100001', 'full_name' => 'Layla Hassan']);
        $policy = new Policy(['policy_number' => 'POL-1']);
        $policy->setRelation('member', $member);

        $claim = new Claim(['treatment_date' => '2026-03-10', 'amount' => '1250.50', 'rejection_reason' => $reason]);
        $claim->id = 7;
        $claim->created_at = '2026-03-12 08:30:00';
        $claim->setRelation('policy', $policy);
        $claim->setRelation('provider', new HealthcareProvider(['name' => $provider]));

        return $claim;
    }
}
