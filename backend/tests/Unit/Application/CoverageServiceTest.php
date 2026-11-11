<?php

namespace Tests\Unit\Application;

use App\Application\Services\CoverageService;
use App\Domain\Members\Contracts\MemberRepository;
use App\Domain\Members\Models\Member;
use App\Domain\Policies\Enums\CoverageState;
use App\Domain\Policies\Models\Policy;
use Illuminate\Database\Eloquent\Collection;
use Mockery;
use Tests\Support\FixedCalendar;
use Tests\TestCase;

/**
 * Coverage view of members. The application is booted so Eloquent can cast
 * attributes, but repositories are mocked and no query is executed.
 */
class CoverageServiceTest extends TestCase
{
    public function test_it_identifies_the_policy_covering_today_as_current(): void
    {
        $member = $this->member([
            $this->policy(2026, '10000.00', approved: '6000.00', pending: '500.00'),
            $this->policy(2025, '8000.00', approved: '8000.00'),
        ]);

        $coverage = $this->service($member, today: '2026-06-15')->getMember(1);

        $this->assertNotNull($coverage->current);
        $this->assertSame('2026-01-01', $coverage->current->policy->coverage_start->toDateString());
        $this->assertSame('4000.00', $coverage->current->benefit->remaining()->toString());
        $this->assertSame('500.00', $coverage->current->benefit->pendingTotal->toString());
        $this->assertCount(2, $coverage->policies);
        $this->assertSame(CoverageState::Expired, $coverage->policies[1]->state);
    }

    public function test_a_member_with_only_an_expired_policy_has_no_current_coverage(): void
    {
        $member = $this->member([$this->policy(2025, '20000.00')]);

        $coverage = $this->service($member, today: '2026-06-15')->getMember(1);

        $this->assertNull($coverage->current);
        $this->assertSame(CoverageState::Expired, $coverage->policies[0]->state);
    }

    public function test_a_policy_that_has_not_started_is_upcoming(): void
    {
        $member = $this->member([$this->policy(2027, '20000.00')]);

        $coverage = $this->service($member, today: '2026-12-31')->getMember(1);

        $this->assertNull($coverage->current);
        $this->assertSame(CoverageState::Upcoming, $coverage->policies[0]->state);
    }

    public function test_coverage_is_active_on_both_boundary_days(): void
    {
        $member = $this->member([$this->policy(2026, '10000.00')]);

        $first = $this->service($member, today: '2026-01-01')->getMember(1);
        $last = $this->service($member, today: '2026-12-31')->getMember(1);

        $this->assertSame(CoverageState::Active, $first->policies[0]->state);
        $this->assertSame(CoverageState::Active, $last->policies[0]->state);
    }

    public function test_a_policy_without_claims_has_its_full_limit_remaining(): void
    {
        $member = $this->member([$this->policy(2026, '10000.00', approved: null, pending: null)]);

        $coverage = $this->service($member, today: '2026-06-15')->getMember(1);

        $this->assertSame('10000.00', $coverage->current->benefit->remaining()->toString());
        $this->assertSame('0.00', $coverage->current->benefit->approvedTotal->toString());
    }

    public function test_it_lists_every_member_and_passes_the_search_term_through(): void
    {
        $members = Mockery::mock(MemberRepository::class);
        $members->shouldReceive('allWithPolicies')->once()->with('hassan')->andReturn(new Collection([
            $this->member([$this->policy(2026, '10000.00')]),
            $this->member([]),
        ]));

        $list = (new CoverageService($members, new FixedCalendar('2026-06-15')))->listMembers('hassan');

        $this->assertCount(2, $list);
        $this->assertNotNull($list[0]->current);
        $this->assertNull($list[1]->current);
        $this->assertSame([], $list[1]->policies);
    }

    /**
     * Service whose repository returns the given member for any id.
     */
    private function service(Member $member, string $today): CoverageService
    {
        $members = Mockery::mock(MemberRepository::class);
        $members->shouldReceive('getWithPolicies')->andReturn($member);

        return new CoverageService($members, new FixedCalendar($today.' 09:00:00'));
    }

    /**
     * An in-memory member with the given policies already loaded.
     *
     * @param  list<Policy>  $policies
     */
    private function member(array $policies): Member
    {
        $member = new Member(['member_number' => 'MBR-1', 'full_name' => 'Test Member']);
        $member->setRelation('policies', new Collection($policies));

        return $member;
    }

    /**
     * An in-memory policy for a calendar year, with claim totals as the
     * repository would have loaded them.
     */
    private function policy(int $year, string $limit, ?string $approved = '0.00', ?string $pending = '0.00'): Policy
    {
        $policy = new Policy([
            'coverage_start' => "{$year}-01-01",
            'coverage_end' => "{$year}-12-31",
            'annual_limit' => $limit,
        ]);
        $policy->setAttribute('approved_total', $approved);
        $policy->setAttribute('pending_total', $pending);

        return $policy;
    }
}
