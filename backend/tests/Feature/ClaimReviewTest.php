<?php

namespace Tests\Feature;

use App\Domain\Claims\Models\Claim;
use App\Domain\Members\Models\Member;
use App\Domain\Policies\Models\Policy;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Review claims: approve or reject pending claims. Decisions are final.
 */
class ClaimReviewTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    private Policy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-15 09:00:00');

        $this->member = Member::factory()->create();
        $this->policy = Policy::factory()->for($this->member)->withLimit('10000.00')->create();
    }

    // ---------------------------------------------------------------------
    // The example flow from the brief
    // ---------------------------------------------------------------------

    public function test_the_example_flow_from_the_brief(): void
    {
        // Annual limit: 10,000 -> 10,000 remaining.
        $this->assertRemaining('10000.00');

        // Submit a claim for 6,000 (Pending) -> 10,000 remaining.
        $first = $this->submit('6000')->assertCreated()->json('data.id');
        $this->assertRemaining('10000.00');

        // Approve the 6,000 claim -> 4,000 remaining.
        $this->postJson("/api/v1/claims/{$first}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.review.remaining_benefit', '4000.00');
        $this->assertRemaining('4000.00');

        // Submit a claim for 5,000 -> 4,000 remaining; approval unavailable.
        $second = $this->submit('5000')->assertCreated()->json('data.id');
        $this->assertRemaining('4000.00');
        $this->getJson("/api/v1/claims/{$second}")
            ->assertOk()
            ->assertJsonPath('data.review.can_approve', false)
            ->assertJsonPath('data.review.can_reject', true)
            ->assertJsonPath('data.review.approval_blocked_code', 'insufficient_benefit');
        $this->postJson("/api/v1/claims/{$second}/approve")
            ->assertUnprocessable()
            ->assertJsonPath('code', 'insufficient_benefit');

        // Reject the 5,000 claim with a reason -> 4,000 remaining.
        $this->postJson("/api/v1/claims/{$second}/reject", ['reason' => 'Exceeds the remaining annual benefit.'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');
        $this->assertRemaining('4000.00');
    }

    // ---------------------------------------------------------------------
    // Claim detail
    // ---------------------------------------------------------------------

    public function test_a_pending_claim_shows_the_available_decisions(): void
    {
        Claim::factory()->for($this->policy)->amount('6000.00')->approved()->create();
        $claim = Claim::factory()->for($this->policy)->amount('1500.00')->create();

        $this->getJson("/api/v1/claims/{$claim->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $claim->id)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.review.can_approve', true)
            ->assertJsonPath('data.review.can_reject', true)
            ->assertJsonPath('data.review.approval_blocked_code', null)
            ->assertJsonPath('data.review.approval_blocked_reason', null)
            ->assertJsonPath('data.review.annual_limit', '10000.00')
            ->assertJsonPath('data.review.approved_total', '6000.00')
            ->assertJsonPath('data.review.remaining_benefit', '4000.00');
    }

    public function test_a_claim_over_the_remaining_benefit_explains_why_approval_is_unavailable(): void
    {
        Claim::factory()->for($this->policy)->amount('6000.00')->approved()->create();
        $claim = Claim::factory()->for($this->policy)->amount('5000.00')->create();

        $this->getJson("/api/v1/claims/{$claim->id}")
            ->assertOk()
            ->assertJsonPath('data.review.can_approve', false)
            ->assertJsonPath('data.review.can_reject', true)
            ->assertJsonPath('data.review.approval_blocked_code', 'insufficient_benefit')
            ->assertJsonPath(
                'data.review.approval_blocked_reason',
                'Approval is unavailable: the requested amount (5,000.00) exceeds the remaining benefit (4,000.00) by 1,000.00.',
            );
    }

    public function test_a_decided_claim_offers_no_decisions(): void
    {
        $claim = Claim::factory()->for($this->policy)->rejected('Not a covered treatment.')->create();

        $this->getJson("/api/v1/claims/{$claim->id}")
            ->assertOk()
            ->assertJsonPath('data.rejection_reason', 'Not a covered treatment.')
            ->assertJsonPath('data.review.can_approve', false)
            ->assertJsonPath('data.review.can_reject', false)
            ->assertJsonPath('data.review.approval_blocked_code', 'claim_already_decided');
    }

    public function test_an_unknown_claim_returns_not_found(): void
    {
        $this->getJson('/api/v1/claims/999999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Claim not found.', 'code' => 'not_found']);
        $this->postJson('/api/v1/claims/999999/approve')->assertNotFound()->assertJsonPath('code', 'not_found');
        $this->postJson('/api/v1/claims/999999/reject', ['reason' => 'Unknown claim.'])
            ->assertNotFound()
            ->assertJsonPath('code', 'not_found');
    }

    // ---------------------------------------------------------------------
    // Approval
    // ---------------------------------------------------------------------

    public function test_approving_sets_the_status_and_decision_time(): void
    {
        $claim = Claim::factory()->for($this->policy)->amount('2500.00')->create();

        $this->travelTo('2026-06-16 13:45:00');

        $this->postJson("/api/v1/claims/{$claim->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.reviewed_at', '2026-06-16T13:45:00Z')
            ->assertJsonPath('data.rejection_reason', null)
            ->assertJsonPath('data.review.can_approve', false)
            ->assertJsonPath('data.review.can_reject', false)
            ->assertJsonPath('data.review.remaining_benefit', '7500.00');

        $this->assertDatabaseHas('claims', [
            'id' => $claim->id,
            'status' => 'approved',
            'reviewed_at' => '2026-06-16 13:45:00',
            'rejection_reason' => null,
        ]);
    }

    public function test_a_claim_exactly_equal_to_the_remaining_benefit_is_approved(): void
    {
        Claim::factory()->for($this->policy)->amount('6000.00')->approved()->create();
        $claim = Claim::factory()->for($this->policy)->amount('4000.00')->create();

        $this->postJson("/api/v1/claims/{$claim->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.review.remaining_benefit', '0.00');
    }

    public function test_a_claim_one_cent_over_the_remaining_benefit_is_blocked_with_an_explanation(): void
    {
        Claim::factory()->for($this->policy)->amount('6000.00')->approved()->create();
        $claim = Claim::factory()->for($this->policy)->amount('4000.01')->create();

        $this->postJson("/api/v1/claims/{$claim->id}/approve")
            ->assertUnprocessable()
            ->assertExactJson([
                'message' => 'Approval is unavailable: the requested amount (4,000.01) exceeds the remaining benefit (4,000.00) by 0.01.',
                'code' => 'insufficient_benefit',
                'details' => [
                    'requested_amount' => '4000.01',
                    'remaining_benefit' => '4000.00',
                    'shortfall' => '0.01',
                    'annual_limit' => '10000.00',
                    'approved_total' => '6000.00',
                ],
            ]);

        $this->assertDatabaseHas('claims', ['id' => $claim->id, 'status' => 'pending', 'reviewed_at' => null]);
        $this->assertRemaining('4000.00');
    }

    public function test_a_claim_larger_than_the_whole_limit_can_be_submitted_but_not_approved(): void
    {
        $id = $this->submit('9999999999.99')->assertCreated()->json('data.id');

        $this->postJson("/api/v1/claims/{$id}/approve")
            ->assertUnprocessable()
            ->assertJsonPath('code', 'insufficient_benefit')
            ->assertJsonPath('details.shortfall', '9999989999.99');
    }

    public function test_other_pending_claims_do_not_block_an_approval(): void
    {
        Claim::factory()->for($this->policy)->amount('9000.00')->create();
        $claim = Claim::factory()->for($this->policy)->amount('9000.00')->create();

        $this->postJson("/api/v1/claims/{$claim->id}/approve")->assertOk();
    }

    public function test_approval_draws_only_on_the_claims_own_policy(): void
    {
        // Last year's policy is exhausted; this year's is untouched.
        $previous = Policy::factory()->for($this->member)->forYear(2025)->withLimit('3000.00')->create();
        Claim::factory()->for($previous)->amount('3000.00')->approved()->create();
        $late = Claim::factory()->for($previous)->amount('500.00')->create();
        $current = Claim::factory()->for($this->policy)->amount('500.00')->create();

        $this->postJson("/api/v1/claims/{$late->id}/approve")
            ->assertUnprocessable()
            ->assertJsonPath('code', 'insufficient_benefit');
        $this->postJson("/api/v1/claims/{$current->id}/approve")->assertOk();
    }

    public function test_approvals_made_in_rapid_succession_stop_at_the_limit(): void
    {
        $claims = Claim::factory()->for($this->policy)->amount('3000.00')->count(5)->create();

        $statuses = $claims->map(
            fn (Claim $claim): int => $this->postJson("/api/v1/claims/{$claim->id}/approve")->status()
        )->all();

        $this->assertSame([200, 200, 200, 422, 422], $statuses);
        $this->assertSame('9000.00', $this->approvedTotal());
        $this->assertRemaining('1000.00');
    }

    // ---------------------------------------------------------------------
    // Rejection
    // ---------------------------------------------------------------------

    public function test_rejecting_stores_the_reason_and_decision_time(): void
    {
        $claim = Claim::factory()->for($this->policy)->amount('2500.00')->create();

        $this->postJson("/api/v1/claims/{$claim->id}/reject", ['reason' => '  Treatment is excluded from coverage.  '])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Treatment is excluded from coverage.')
            ->assertJsonPath('data.reviewed_at', '2026-06-15T09:00:00Z')
            ->assertJsonPath('data.review.can_approve', false)
            ->assertJsonPath('data.review.can_reject', false);

        $this->assertRemaining('10000.00');
    }

    public function test_rejection_requires_a_reason(): void
    {
        $claim = Claim::factory()->for($this->policy)->create();

        foreach ([[], ['reason' => ''], ['reason' => '   '], ['reason' => null]] as $payload) {
            $this->postJson("/api/v1/claims/{$claim->id}/reject", $payload)
                ->assertUnprocessable()
                ->assertJsonPath('code', 'validation_failed')
                ->assertJsonPath('errors.reason.0', 'Please give a reason for rejecting this claim.');
        }

        $this->assertDatabaseHas('claims', ['id' => $claim->id, 'status' => 'pending', 'rejection_reason' => null]);
    }

    public function test_a_rejection_reason_must_be_meaningful_text_within_limits(): void
    {
        $claim = Claim::factory()->for($this->policy)->create();

        $this->postJson("/api/v1/claims/{$claim->id}/reject", ['reason' => 'No'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.reason.0', 'The rejection reason must be at least 5 characters.');
        $this->postJson("/api/v1/claims/{$claim->id}/reject", ['reason' => str_repeat('a', 1001)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');
        $this->postJson("/api/v1/claims/{$claim->id}/reject", ['reason' => ['not', 'text']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->assertDatabaseHas('claims', ['id' => $claim->id, 'status' => 'pending']);
    }

    public function test_a_claim_that_cannot_be_approved_can_be_rejected(): void
    {
        Claim::factory()->for($this->policy)->amount('10000.00')->approved()->create();
        $claim = Claim::factory()->for($this->policy)->amount('1.00')->create();

        $this->postJson("/api/v1/claims/{$claim->id}/approve")->assertUnprocessable();
        $this->postJson("/api/v1/claims/{$claim->id}/reject", ['reason' => 'Annual limit reached.'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');
    }

    // ---------------------------------------------------------------------
    // Final decisions
    // ---------------------------------------------------------------------

    public function test_an_approved_claim_cannot_be_approved_again(): void
    {
        $claim = Claim::factory()->for($this->policy)->amount('6000.00')->create();
        $this->postJson("/api/v1/claims/{$claim->id}/approve")->assertOk();
        $firstDecision = $claim->fresh()->reviewed_at;

        $this->travelTo('2026-06-20 09:00:00');

        $this->postJson("/api/v1/claims/{$claim->id}/approve")
            ->assertConflict()
            ->assertJsonPath('code', 'claim_already_decided')
            ->assertJsonPath('message', 'This claim has already been approved and can no longer be changed.')
            ->assertJsonPath('details.status', 'approved');

        // The benefit was reduced exactly once and the decision time is untouched.
        $this->assertRemaining('4000.00');
        $this->assertTrue($firstDecision->equalTo($claim->fresh()->reviewed_at));
    }

    public function test_an_approved_claim_cannot_be_rejected(): void
    {
        $claim = Claim::factory()->for($this->policy)->amount('6000.00')->approved()->create();

        $this->postJson("/api/v1/claims/{$claim->id}/reject", ['reason' => 'Approved by mistake.'])
            ->assertConflict()
            ->assertJsonPath('code', 'claim_already_decided');

        $this->assertDatabaseHas('claims', ['id' => $claim->id, 'status' => 'approved', 'rejection_reason' => null]);
        $this->assertRemaining('4000.00');
    }

    public function test_a_rejected_claim_cannot_be_approved(): void
    {
        $claim = Claim::factory()->for($this->policy)->amount('100.00')->rejected('Duplicate claim.')->create();

        $this->postJson("/api/v1/claims/{$claim->id}/approve")
            ->assertConflict()
            ->assertJsonPath('code', 'claim_already_decided')
            ->assertJsonPath('message', 'This claim has already been rejected and can no longer be changed.');

        $this->assertDatabaseHas('claims', ['id' => $claim->id, 'status' => 'rejected']);
        $this->assertRemaining('10000.00');
    }

    public function test_a_rejected_claim_cannot_be_rejected_again(): void
    {
        $claim = Claim::factory()->for($this->policy)->rejected('Duplicate claim.')->create();

        $this->postJson("/api/v1/claims/{$claim->id}/reject", ['reason' => 'A different reason.'])
            ->assertConflict()
            ->assertJsonPath('code', 'claim_already_decided');

        $this->assertDatabaseHas('claims', ['id' => $claim->id, 'rejection_reason' => 'Duplicate claim.']);
    }

    public function test_claims_cannot_be_edited_or_deleted_through_the_api(): void
    {
        $claim = Claim::factory()->for($this->policy)->approved()->create();

        $this->putJson("/api/v1/claims/{$claim->id}", ['amount' => '1.00'])->assertStatus(405);
        $this->patchJson("/api/v1/claims/{$claim->id}", ['status' => 'pending'])->assertStatus(405);
        $this->deleteJson("/api/v1/claims/{$claim->id}")->assertStatus(405);
    }

    // ---------------------------------------------------------------------
    // Database safety net
    // ---------------------------------------------------------------------

    public function test_the_database_refuses_inconsistent_decision_data(): void
    {
        $claim = Claim::factory()->for($this->policy)->create();

        foreach ([
            ['status' => 'rejected', 'reviewed_at' => now()],             // rejected without a reason
            ['status' => 'approved'],                                      // decided without a decision time
            ['status' => 'approved', 'reviewed_at' => now(), 'rejection_reason' => 'x'], // approved with a reason
            ['amount' => '0.00'],                                          // non-positive amount
        ] as $invalid) {
            try {
                Claim::query()->whereKey($claim->id)->update($invalid);
                $this->fail('The database accepted inconsistent claim data: '.json_encode($invalid));
            } catch (QueryException $exception) {
                $this->assertStringContainsString('Check constraint', $exception->getMessage());
            }
        }
    }

    /**
     * Submit a claim for the default member.
     */
    private function submit(string $amount): TestResponse
    {
        return $this->postJson('/api/v1/claims', [
            'member_id' => $this->member->id,
            'provider_name' => 'Cairo Medical Center',
            'treatment_date' => '2026-06-01',
            'amount' => $amount,
        ]);
    }

    /**
     * Assert the member's remaining benefit as reported by the coverage endpoint.
     */
    private function assertRemaining(string $expected): void
    {
        $this->getJson("/api/v1/members/{$this->member->id}")
            ->assertOk()
            ->assertJsonPath('data.current_policy.remaining_benefit', $expected);
    }

    /**
     * Sum of approved claims on the default policy, straight from the database.
     */
    private function approvedTotal(): string
    {
        return number_format((float) Claim::query()
            ->where('policy_id', $this->policy->id)
            ->where('status', 'approved')
            ->sum('amount'), 2, '.', '');
    }
}
