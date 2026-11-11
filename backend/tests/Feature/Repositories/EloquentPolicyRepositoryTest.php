<?php

namespace Tests\Feature\Repositories;

use App\Domain\Claims\Models\Claim;
use App\Domain\Members\Models\Member;
use App\Domain\Policies\Models\Policy;
use App\Infrastructure\Repositories\EloquentPolicyRepository;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Policy lookups and benefit totals against the real database.
 */
class EloquentPolicyRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private EloquentPolicyRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new EloquentPolicyRepository;
    }

    public function test_it_finds_the_policy_covering_a_date_including_both_boundaries(): void
    {
        $member = Member::factory()->create();
        $previous = Policy::factory()->for($member)->forYear(2025)->create();
        $current = Policy::factory()->for($member)->forYear(2026)->create();

        $this->assertSame($previous->id, $this->repository->findCovering($member->id, $this->day('2025-01-01'))?->id);
        $this->assertSame($previous->id, $this->repository->findCovering($member->id, $this->day('2025-12-31'))?->id);
        $this->assertSame($current->id, $this->repository->findCovering($member->id, $this->day('2026-01-01'))?->id);
        $this->assertSame($current->id, $this->repository->findCovering($member->id, $this->day('2026-12-31'))?->id);
        $this->assertNull($this->repository->findCovering($member->id, $this->day('2024-12-31')));
        $this->assertNull($this->repository->findCovering($member->id, $this->day('2027-01-01')));
    }

    public function test_it_never_returns_another_members_policy(): void
    {
        $insured = Policy::factory()->create();
        $uninsured = Member::factory()->create();

        $this->assertNotNull($this->repository->findCovering($insured->member_id, $this->day('2026-06-01')));
        $this->assertNull($this->repository->findCovering($uninsured->id, $this->day('2026-06-01')));
    }

    public function test_an_archived_policy_does_not_cover_new_claims(): void
    {
        $policy = Policy::factory()->create();
        $policy->delete();

        $this->assertNull($this->repository->findCovering($policy->member_id, $this->day('2026-06-01')));
    }

    public function test_benefit_summary_counts_only_approved_claims_against_the_limit(): void
    {
        $policy = Policy::factory()->withLimit('10000.00')->create();
        Claim::factory()->for($policy)->amount('2500.25')->approved()->create();
        Claim::factory()->for($policy)->amount('1000.50')->approved()->create();
        Claim::factory()->for($policy)->amount('700.00')->create();
        Claim::factory()->for($policy)->amount('9999.99')->rejected()->create();
        // Claims of other policies never leak into the totals.
        Claim::factory()->amount('5000.00')->approved()->create();

        $summary = $this->repository->benefitSummary($policy);

        $this->assertSame('10000.00', $summary->annualLimit->toString());
        $this->assertSame('3500.75', $summary->approvedTotal->toString());
        $this->assertSame('700.00', $summary->pendingTotal->toString());
        $this->assertSame('6499.25', $summary->remaining()->toString());
    }

    public function test_benefit_summary_of_a_policy_without_claims_is_the_full_limit(): void
    {
        $policy = Policy::factory()->withLimit('5000.00')->create();

        $summary = $this->repository->benefitSummary($policy);

        $this->assertSame('0.00', $summary->approvedTotal->toString());
        $this->assertSame('5000.00', $summary->remaining()->toString());
    }

    public function test_lock_for_claim_returns_the_claims_policy_inside_a_transaction(): void
    {
        $policy = Policy::factory()->create();
        $claim = Claim::factory()->for($policy)->create();

        $locked = DB::transaction(fn () => $this->repository->lockForClaim($claim->id));

        $this->assertSame($policy->id, $locked->id);
    }

    public function test_lock_for_claim_reports_an_unknown_claim(): void
    {
        $this->expectException(ModelNotFoundException::class);

        DB::transaction(fn () => $this->repository->lockForClaim(999999));
    }

    public function test_locked_benefit_summary_matches_the_display_summary_without_contention(): void
    {
        $policy = Policy::factory()->withLimit('8000.00')->create();
        Claim::factory()->for($policy)->amount('3000.00')->approved()->create();

        $locked = DB::transaction(fn () => $this->repository->lockedBenefitSummary($policy));

        $this->assertSame('5000.00', $locked->remaining()->toString());
    }

    /**
     * A calendar day as an immutable date.
     */
    private function day(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date);
    }
}
