<?php

namespace Tests\Feature;

use App\Domain\Claims\Models\Claim;
use App\Domain\Members\Models\Member;
use App\Domain\Policies\Models\Policy;
use App\Domain\Providers\Models\HealthcareProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Find claims: search by member number, filter by status, sort, paginate, export.
 */
class ClaimSearchTest extends TestCase
{
    use RefreshDatabase;

    private Policy $layla;

    private Policy $omar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-15 09:00:00');

        $this->layla = Policy::factory()
            ->for(Member::factory()->create(['member_number' => 'MBR-100001', 'full_name' => 'Layla Hassan']))
            ->create();
        $this->omar = Policy::factory()
            ->for(Member::factory()->create(['member_number' => 'MBR-200002', 'full_name' => 'Omar Farouk']))
            ->create();
    }

    public function test_it_lists_claims_newest_first_with_pagination_metadata(): void
    {
        $old = $this->claim($this->layla, submittedAt: '2026-03-01 10:00:00');
        $new = $this->claim($this->omar, submittedAt: '2026-05-01 10:00:00');

        $this->getJson('/api/v1/claims')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$new->id, $old->id])
            ->assertJsonPath('data.0.member.member_number', 'MBR-200002')
            ->assertJsonPath('data.0.status', 'pending')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.last_page', 1);
    }

    public function test_an_empty_result_is_a_successful_empty_page(): void
    {
        $this->getJson('/api/v1/claims')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    // ---------------------------------------------------------------------
    // Search by member number
    // ---------------------------------------------------------------------

    public function test_it_searches_by_exact_member_number(): void
    {
        $mine = $this->claim($this->layla);
        $this->claim($this->omar);

        $this->getJson('/api/v1/claims?member_number=MBR-100001')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$mine->id]);
    }

    public function test_member_number_search_matches_partial_text_in_any_letter_case(): void
    {
        $mine = $this->claim($this->omar);
        $this->claim($this->layla);

        foreach (['200002', 'mbr-2', ' MBR-200002 '] as $term) {
            $this->getJson('/api/v1/claims?member_number='.urlencode($term))
                ->assertOk()
                ->assertJsonPath('data.*.id', [$mine->id]);
        }
    }

    public function test_an_unknown_member_number_returns_no_claims(): void
    {
        $this->claim($this->layla);

        $this->getJson('/api/v1/claims?member_number=MBR-999999')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_search_text_is_matched_literally(): void
    {
        $this->claim($this->layla);

        // "%" and "_" are LIKE wildcards; they must not match everything.
        foreach (['%', '_', 'MBR-1%1', "' OR 1=1 --"] as $term) {
            $this->getJson('/api/v1/claims?member_number='.urlencode($term))
                ->assertOk()
                ->assertJsonCount(0, 'data');
        }
    }

    public function test_it_filters_by_member_id(): void
    {
        $mine = $this->claim($this->layla);
        $this->claim($this->omar);

        $this->getJson('/api/v1/claims?member_id='.$this->layla->member_id)
            ->assertOk()
            ->assertJsonPath('data.*.id', [$mine->id]);
    }

    public function test_a_members_claims_include_those_made_under_earlier_policies(): void
    {
        $previous = Policy::factory()->for($this->layla->member)->forYear(2025)->create();
        $this->claim($previous);
        $this->claim($this->layla);

        $this->getJson('/api/v1/claims?member_number=MBR-100001')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    // ---------------------------------------------------------------------
    // Filter by status
    // ---------------------------------------------------------------------

    /**
     * @return array<string, array{string}>
     */
    public static function statuses(): array
    {
        return ['pending' => ['pending'], 'approved' => ['approved'], 'rejected' => ['rejected']];
    }

    #[DataProvider('statuses')]
    public function test_it_filters_by_status(string $status): void
    {
        $claims = [
            'pending' => $this->claim($this->layla),
            'approved' => Claim::factory()->for($this->layla)->approved()->create(),
            'rejected' => Claim::factory()->for($this->layla)->rejected()->create(),
        ];

        $this->getJson("/api/v1/claims?status={$status}")
            ->assertOk()
            ->assertJsonPath('data.*.id', [$claims[$status]->id])
            ->assertJsonPath('data.0.status', $status);
    }

    public function test_member_number_and_status_combine(): void
    {
        $match = Claim::factory()->for($this->layla)->approved()->create();
        $this->claim($this->layla);
        Claim::factory()->for($this->omar)->approved()->create();

        $this->getJson('/api/v1/claims?member_number=100001&status=approved')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$match->id]);
    }

    public function test_empty_filters_are_ignored(): void
    {
        $this->claim($this->layla);

        $this->getJson('/api/v1/claims?member_number=&status=&sort=&direction=')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // ---------------------------------------------------------------------
    // Sorting
    // ---------------------------------------------------------------------

    public function test_it_sorts_by_amount_in_both_directions(): void
    {
        $small = $this->claim($this->layla, amount: '99.99');
        $large = $this->claim($this->layla, amount: '1000.00');
        $medium = $this->claim($this->layla, amount: '100.00');

        // Amounts are compared as numbers, not as text ("99.99" < "100.00").
        $this->getJson('/api/v1/claims?sort=amount&direction=asc')
            ->assertJsonPath('data.*.id', [$small->id, $medium->id, $large->id]);
        $this->getJson('/api/v1/claims?sort=amount&direction=desc')
            ->assertJsonPath('data.*.id', [$large->id, $medium->id, $small->id]);
    }

    public function test_it_sorts_by_treatment_date_and_member_number(): void
    {
        $first = Claim::factory()->for($this->omar)->create(['treatment_date' => '2026-02-01']);
        $second = Claim::factory()->for($this->layla)->create(['treatment_date' => '2026-04-01']);

        $this->getJson('/api/v1/claims?sort=treatment_date&direction=asc')
            ->assertJsonPath('data.*.id', [$first->id, $second->id]);
        $this->getJson('/api/v1/claims?sort=member_number&direction=asc')
            ->assertJsonPath('data.*.id', [$second->id, $first->id]);
        $this->getJson('/api/v1/claims?sort=member_number&direction=desc')
            ->assertJsonPath('data.*.id', [$first->id, $second->id]);
    }

    public function test_claims_with_equal_sort_values_keep_a_stable_order_across_pages(): void
    {
        $claims = Claim::factory()->for($this->layla)->amount('50.00')->count(5)->create();

        $firstPage = $this->getJson('/api/v1/claims?sort=amount&direction=asc&per_page=3')->json('data.*.id');
        $secondPage = $this->getJson('/api/v1/claims?sort=amount&direction=asc&per_page=3&page=2')->json('data.*.id');

        $this->assertSame($claims->pluck('id')->all(), array_merge($firstPage, $secondPage));
    }

    // ---------------------------------------------------------------------
    // Pagination
    // ---------------------------------------------------------------------

    public function test_it_paginates(): void
    {
        Claim::factory()->for($this->layla)->count(12)->create();

        $this->getJson('/api/v1/claims')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson('/api/v1/claims?page=2&per_page=5')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 3);

        $this->getJson('/api/v1/claims?page=99')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_listing_a_page_uses_a_constant_number_of_queries(): void
    {
        Policy::factory()->count(6)->create()->each(fn (Policy $policy) => $this->claim($policy));

        // Count, page of claims, policies, members, providers.
        $this->expectsDatabaseQueryCount(5);

        $this->getJson('/api/v1/claims')->assertOk()->assertJsonCount(6, 'data');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidQueries(): array
    {
        return [
            'unknown status' => ['status=paid', 'status'],
            'unknown sort column' => ['sort=policy_id', 'sort'],
            'sql in sort column' => ['sort=amount;DROP TABLE claims', 'sort'],
            'unknown direction' => ['direction=sideways', 'direction'],
            'page zero' => ['page=0', 'page'],
            'page not a number' => ['page=abc', 'page'],
            'per page too large' => ['per_page=101', 'per_page'],
            'per page zero' => ['per_page=0', 'per_page'],
            'member number too long' => ['member_number='.'1234567890123456789012', 'member_number'],
            'member id not a number' => ['member_id=abc', 'member_id'],
        ];
    }

    #[DataProvider('invalidQueries')]
    public function test_invalid_query_parameters_are_rejected(string $query, string $field): void
    {
        $this->getJson("/api/v1/claims?{$query}")
            ->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors($field);
    }

    // ---------------------------------------------------------------------
    // CSV export
    // ---------------------------------------------------------------------

    public function test_it_exports_the_filtered_claims_as_csv(): void
    {
        $provider = HealthcareProvider::factory()->create(['name' => 'Cairo Medical Center']);
        $approved = Claim::factory()->for($this->layla)->for($provider, 'provider')->amount('1250.50')->approved()
            ->create(['treatment_date' => '2026-03-10', 'created_at' => '2026-03-12 08:30:00']);
        Claim::factory()->for($this->layla)->create();
        Claim::factory()->for($this->omar)->approved()->create();

        $response = $this->get('/api/v1/claims/export?member_number=MBR-100001&status=approved');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertDownload('claims-20260615-090000.csv');

        $rows = $this->csvRows($response->streamedContent());

        $this->assertCount(2, $rows);
        $this->assertSame([
            'Reference', 'Member Number', 'Member Name', 'Policy Number', 'Healthcare Provider', 'Treatment Date',
            'Amount', 'Status', 'Submitted At (UTC)', 'Reviewed At (UTC)', 'Rejection Reason',
        ], $rows[0]);
        $this->assertSame([
            $approved->reference, 'MBR-100001', 'Layla Hassan', $this->layla->policy_number, 'Cairo Medical Center',
            '2026-03-10', '1250.50', 'Approved', '2026-03-12 08:30:00', '2026-06-15 09:00:00', '',
        ], $rows[1]);
    }

    public function test_the_export_is_not_limited_to_one_page(): void
    {
        Claim::factory()->for($this->layla)->count(25)->create();

        $rows = $this->csvRows($this->get('/api/v1/claims/export')->assertOk()->streamedContent());

        $this->assertCount(26, $rows);
    }

    public function test_the_export_neutralises_spreadsheet_formulas_and_quotes_special_characters(): void
    {
        $provider = HealthcareProvider::factory()->create(['name' => '=HYPERLINK("http://evil.test","Click")']);
        Claim::factory()->for($this->layla)->for($provider, 'provider')
            ->rejected("Line one,\nwith a \"quote\"")
            ->create();

        $rows = $this->csvRows($this->get('/api/v1/claims/export')->assertOk()->streamedContent());

        $this->assertSame('\'=HYPERLINK("http://evil.test","Click")', $rows[1][4]);
        $this->assertSame("Line one,\nwith a \"quote\"", $rows[1][10]);
    }

    public function test_the_export_validates_its_filters(): void
    {
        $this->getJson('/api/v1/claims/export?status=paid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_an_export_without_matches_contains_only_the_headings(): void
    {
        $rows = $this->csvRows($this->get('/api/v1/claims/export?member_number=nobody')->assertOk()->streamedContent());

        $this->assertCount(1, $rows);
    }

    /**
     * Create a pending claim, optionally with a submission time and amount.
     */
    private function claim(Policy $policy, ?string $submittedAt = null, string $amount = '100.00'): Claim
    {
        return Claim::factory()->for($policy)->amount($amount)->create(
            $submittedAt === null ? [] : ['created_at' => $submittedAt]
        );
    }

    /**
     * Parse CSV text (with a UTF-8 byte order mark) into rows.
     *
     * @return list<list<string>>
     */
    private function csvRows(string $content): array
    {
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        $stream = fopen('php://memory', 'r+');
        fwrite($stream, substr($content, 3));
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream, null, ',', '"', '')) !== false) {
            $rows[] = $row;
        }
        fclose($stream);

        return $rows;
    }
}
