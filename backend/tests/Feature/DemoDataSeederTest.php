<?php

namespace Tests\Feature;

use App\Domain\Claims\Models\Claim;
use App\Domain\Members\Models\Member;
use App\Domain\Policies\Models\Policy;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The demo data satisfies the brief and every business rule, and seeding
 * on start-up never disturbs data that already exists.
 */
class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-15 09:00:00');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_it_creates_at_least_five_members_with_different_limits(): void
    {
        $this->assertGreaterThanOrEqual(5, Member::query()->count());

        $currentLimits = Policy::query()
            ->whereDate('coverage_start', '2026-01-01')
            ->pluck('annual_limit')
            ->all();

        $this->assertGreaterThanOrEqual(5, count($currentLimits));
        $this->assertSame(count($currentLimits), count(array_unique($currentLimits)));
    }

    public function test_each_member_has_exactly_one_policy_covering_the_current_calendar_year(): void
    {
        foreach (Member::with('policies')->get() as $member) {
            $this->assertCount(1, $member->policies, "{$member->member_number} must have exactly one policy.");

            $policy = $member->policies->first();
            $this->assertSame('2026-01-01', $policy->coverage_start->toDateString());
            $this->assertSame('2026-12-31', $policy->coverage_end->toDateString());
        }
    }

    public function test_claims_exist_in_every_status(): void
    {
        $this->assertEqualsCanonicalizing(
            ['pending', 'approved', 'rejected'],
            Claim::query()->distinct()->pluck('status')->map->value->all(),
        );
    }

    public function test_every_claim_respects_the_business_rules(): void
    {
        foreach (Claim::with('policy')->get() as $claim) {
            $day = $claim->treatment_date->toDateString();

            $this->assertTrue($claim->policy->covers($day), "Claim {$claim->id} is outside its coverage.");
            $this->assertLessThanOrEqual('2026-06-15', $day, "Claim {$claim->id} is dated in the future.");
            $this->assertTrue($claim->created_at->lessThanOrEqualTo(now()));
            $this->assertSame($claim->isPending(), $claim->reviewed_at === null);
        }
    }

    public function test_approved_totals_never_exceed_annual_limits(): void
    {
        $overdrawn = DB::table('policies')
            ->leftJoin('claims', function ($join): void {
                $join->on('claims.policy_id', '=', 'policies.id')->where('claims.status', 'approved');
            })
            ->select('policies.id')
            ->groupBy('policies.id', 'policies.annual_limit')
            ->havingRaw('COALESCE(SUM(claims.amount), 0) > policies.annual_limit')
            ->pluck('policies.id');

        $this->assertSame([], $overdrawn->all(), 'Policies whose approved claims exceed the annual limit.');
    }

    public function test_it_includes_the_scenarios_the_walkthrough_relies_on(): void
    {
        // A fresh 10,000 limit for the brief's example flow.
        $this->getJson('/api/v1/members?search=MBR-100001')
            ->assertJsonPath('data.0.current_policy.annual_limit', '10000.00')
            ->assertJsonPath('data.0.current_policy.remaining_benefit', '10000.00');

        // Every member is covered today.
        $this->getJson('/api/v1/dashboard/stats')
            ->assertJsonPath('data.members.with_active_coverage', Member::query()->count());

        // A pending claim exactly equal to the remaining benefit (approvable)...
        $this->getJson('/api/v1/members?search=MBR-100004')
            ->assertJsonPath('data.0.current_policy.remaining_benefit', '1500.00');

        // ...and a pending claim that cannot be approved for lack of benefit.
        $blocked = Claim::query()
            ->where('status', 'pending')
            ->get()
            ->filter(fn (Claim $claim) => $this->getJson("/api/v1/claims/{$claim->id}")->json('data.review.can_approve') === false);

        $this->assertNotEmpty($blocked);
    }

    public function test_seeding_again_changes_nothing(): void
    {
        $counts = $this->counts();
        $claim = Claim::query()->where('status', 'pending')->firstOrFail();
        $claim->approve(now());
        $claim->save();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($counts, $this->counts());
        $this->assertSame('approved', $claim->fresh()->status->value);
    }

    /**
     * Row counts of every seeded table.
     *
     * @return array<string, int>
     */
    private function counts(): array
    {
        return collect(['members', 'policies', 'healthcare_providers', 'claims'])
            ->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()])
            ->all();
    }
}
