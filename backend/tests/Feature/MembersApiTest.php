<?php

namespace Tests\Feature;

use App\Domain\Claims\Models\Claim;
use App\Domain\Members\Models\Member;
use App\Domain\Policies\Models\Policy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * View coverage: name, member number, coverage dates, limit and remaining benefit.
 */
class MembersApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-15 10:00:00');
    }

    public function test_it_lists_members_with_coverage_and_remaining_benefit(): void
    {
        $member = Member::factory()->create(['member_number' => 'MBR-100001', 'full_name' => 'Layla Hassan']);
        $policy = Policy::factory()->for($member)->withLimit('10000.00')->create();
        Claim::factory()->for($policy)->amount('6000.00')->approved()->create();
        Claim::factory()->for($policy)->amount('5000.00')->create();
        Claim::factory()->for($policy)->amount('700.00')->rejected()->create();

        $this->getJson('/api/v1/members')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.member_number', 'MBR-100001')
            ->assertJsonPath('data.0.full_name', 'Layla Hassan')
            ->assertJsonPath('data.0.current_policy.coverage_start', '2026-01-01')
            ->assertJsonPath('data.0.current_policy.coverage_end', '2026-12-31')
            ->assertJsonPath('data.0.current_policy.state', 'active')
            ->assertJsonPath('data.0.current_policy.annual_limit', '10000.00')
            ->assertJsonPath('data.0.current_policy.approved_total', '6000.00')
            ->assertJsonPath('data.0.current_policy.pending_total', '5000.00')
            ->assertJsonPath('data.0.current_policy.remaining_benefit', '4000.00')
            ->assertJsonPath('data.0.current_policy.used_percentage', 60);
    }

    public function test_pending_and_rejected_claims_do_not_reduce_the_remaining_benefit(): void
    {
        $policy = Policy::factory()->withLimit('10000.00')->create();
        Claim::factory()->for($policy)->amount('9000.00')->create();
        Claim::factory()->for($policy)->amount('9000.00')->rejected()->create();

        $this->getJson('/api/v1/members')
            ->assertOk()
            ->assertJsonPath('data.0.current_policy.remaining_benefit', '10000.00');
    }

    public function test_members_are_ordered_by_member_number(): void
    {
        Member::factory()->create(['member_number' => 'MBR-300000']);
        Member::factory()->create(['member_number' => 'MBR-100000']);
        Member::factory()->create(['member_number' => 'MBR-200000']);

        $this->getJson('/api/v1/members')
            ->assertOk()
            ->assertJsonPath('data.*.member_number', ['MBR-100000', 'MBR-200000', 'MBR-300000']);
    }

    public function test_members_can_be_searched_by_name_or_member_number(): void
    {
        Member::factory()->create(['member_number' => 'MBR-100001', 'full_name' => 'Layla Hassan']);
        Member::factory()->create(['member_number' => 'MBR-100002', 'full_name' => 'Omar Farouk']);

        $this->getJson('/api/v1/members?search=farouk')
            ->assertOk()
            ->assertJsonPath('data.*.member_number', ['MBR-100002']);

        $this->getJson('/api/v1/members?search=100001')
            ->assertOk()
            ->assertJsonPath('data.*.full_name', ['Layla Hassan']);

        // LIKE wildcards in the search text are treated literally.
        $this->getJson('/api/v1/members?search=%25')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_a_member_without_a_policy_covering_today_has_no_current_policy(): void
    {
        $member = Member::factory()->create();
        Policy::factory()->for($member)->forYear(2025)->create();

        $this->getJson("/api/v1/members/{$member->id}")
            ->assertOk()
            ->assertJsonPath('data.current_policy', null)
            ->assertJsonCount(1, 'data.policies')
            ->assertJsonPath('data.policies.0.state', 'expired');
    }

    public function test_it_shows_one_member_with_all_policies_newest_first(): void
    {
        $member = Member::factory()->create();
        $previous = Policy::factory()->for($member)->forYear(2025)->withLimit('8000.00')->create();
        $current = Policy::factory()->for($member)->withLimit('12000.00')->create();
        Claim::factory()->for($previous)->amount('8000.00')->approved()->create();
        Claim::factory()->for($current)->amount('2500.50')->approved()->create();

        $this->getJson("/api/v1/members/{$member->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $member->id)
            ->assertJsonPath('data.current_policy.id', $current->id)
            ->assertJsonPath('data.current_policy.remaining_benefit', '9499.50')
            ->assertJsonPath('data.policies.0.id', $current->id)
            ->assertJsonPath('data.policies.1.id', $previous->id)
            // Each policy has its own benefit pool.
            ->assertJsonPath('data.policies.1.remaining_benefit', '0.00');
    }

    public function test_an_unknown_member_returns_not_found(): void
    {
        $this->getJson('/api/v1/members/999999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Member not found.', 'code' => 'not_found']);
    }

    public function test_a_non_numeric_member_id_returns_not_found(): void
    {
        $this->getJson('/api/v1/members/abc')->assertNotFound();
    }

    public function test_listing_members_uses_a_constant_number_of_queries(): void
    {
        Policy::factory()->count(5)->create()->each(
            fn (Policy $policy) => Claim::factory()->for($policy)->approved()->create()
        );

        $this->expectsDatabaseQueryCount(2);

        $this->getJson('/api/v1/members')->assertOk()->assertJsonCount(5, 'data');
    }
}
