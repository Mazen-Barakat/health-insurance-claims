<?php

namespace Tests\Feature;

use App\Domain\Claims\Models\Claim;
use App\Domain\Members\Models\Member;
use App\Domain\Policies\Models\Policy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Summary figures and business settings for the operations team.
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-15 09:00:00');
    }

    public function test_it_reports_zeroes_for_an_empty_system(): void
    {
        $this->getJson('/api/v1/dashboard/stats')
            ->assertOk()
            ->assertExactJson(['data' => [
                'members' => ['total' => 0, 'with_active_coverage' => 0],
                'claims' => [
                    'total' => 0,
                    'pending' => ['count' => 0, 'amount' => '0.00'],
                    'approved' => ['count' => 0, 'amount' => '0.00'],
                    'rejected' => ['count' => 0, 'amount' => '0.00'],
                ],
                'recent_claims' => [],
            ]]);
    }

    public function test_it_counts_members_and_totals_claims_by_status(): void
    {
        $active = Policy::factory()->create();
        Policy::factory()->forYear(2025)->create();   // expired coverage
        Member::factory()->create();                   // no policy at all

        Claim::factory()->for($active)->amount('1000.10')->approved()->create();
        Claim::factory()->for($active)->amount('2000.20')->approved()->create();
        Claim::factory()->for($active)->amount('300.00')->create();
        Claim::factory()->for($active)->amount('45.55')->rejected()->create();

        $this->getJson('/api/v1/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('data.members.total', 3)
            ->assertJsonPath('data.members.with_active_coverage', 1)
            ->assertJsonPath('data.claims.total', 4)
            ->assertJsonPath('data.claims.approved', ['count' => 2, 'amount' => '3000.30'])
            ->assertJsonPath('data.claims.pending', ['count' => 1, 'amount' => '300.00'])
            ->assertJsonPath('data.claims.rejected', ['count' => 1, 'amount' => '45.55']);
    }

    public function test_it_lists_the_five_most_recently_submitted_claims(): void
    {
        $policy = Policy::factory()->create();
        $ids = [];
        foreach (range(1, 7) as $day) {
            $ids[] = Claim::factory()->for($policy)->create(['created_at' => "2026-06-0{$day} 10:00:00"])->id;
        }

        $this->getJson('/api/v1/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('data.recent_claims.*.id', array_slice(array_reverse($ids), 0, 5))
            ->assertJsonPath('data.recent_claims.0.member.id', $policy->member_id);
    }

    public function test_settings_expose_currency_timezone_and_the_business_date(): void
    {
        // 22:30 UTC on 15 June is already 16 June in Cairo.
        $this->travelTo('2026-06-15 22:30:00');

        $this->getJson('/api/v1/settings')
            ->assertOk()
            ->assertExactJson(['data' => [
                'currency' => 'EGP',
                'timezone' => 'Africa/Cairo',
                'today' => '2026-06-16',
            ]]);
    }
}
