<?php

namespace Tests\Feature;

use App\Domain\Claims\Models\Claim;
use App\Domain\Members\Models\Member;
use App\Domain\Policies\Models\Policy;
use App\Domain\Providers\Models\HealthcareProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Possible duplicates: an existing claim with the same member, provider,
 * treatment date and amount. They are reported, never blocked.
 */
class PossibleDuplicateClaimsTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    private Policy $policy;

    private HealthcareProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-15 09:00:00');

        $this->member = Member::factory()->create();
        $this->policy = Policy::factory()->for($this->member)->create();
        $this->provider = HealthcareProvider::factory()->create(['name' => 'Cairo Medical Center']);
    }

    public function test_a_claim_with_the_same_member_provider_date_and_amount_is_reported(): void
    {
        $existing = $this->existingClaim();

        $this->check()
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $existing->id)
            ->assertJsonPath('data.0.reference', $existing->reference);
    }

    public function test_the_provider_name_matches_regardless_of_case_and_spacing(): void
    {
        $this->existingClaim();

        $this->check(['provider_name' => '  cairo   MEDICAL center '])
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_claims_that_differ_in_any_one_field_are_not_reported(): void
    {
        $this->existingClaim();
        $otherMember = Member::factory()->create();
        Policy::factory()->for($otherMember)->create();

        $this->check(['amount' => '1500.01'])->assertJsonCount(0, 'data');
        $this->check(['treatment_date' => '2026-06-02'])->assertJsonCount(0, 'data');
        $this->check(['provider_name' => 'Nile Valley Hospital'])->assertJsonCount(0, 'data');
        $this->check(['member_id' => $otherMember->id])->assertJsonCount(0, 'data');
    }

    public function test_decided_claims_are_reported_too(): void
    {
        Claim::factory()->for($this->policy)->for($this->provider, 'provider')->amount('1500.00')
            ->rejected()->create(['treatment_date' => '2026-06-01']);

        $this->check()->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'rejected');
    }

    public function test_the_check_uses_the_same_validation_as_a_submission(): void
    {
        $this->check(['amount' => '10.123', 'treatment_date' => '2026-06-16'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount']);
        $this->check(['member_id' => 999999])->assertUnprocessable()->assertJsonValidationErrors('member_id');
    }

    public function test_a_possible_duplicate_never_blocks_a_submission(): void
    {
        $this->existingClaim();

        $this->postJson('/api/v1/claims', $this->payload())->assertCreated();

        $this->assertDatabaseCount('claims', 2);
    }

    public function test_the_claim_page_lists_other_matching_claims_but_not_itself(): void
    {
        $first = $this->existingClaim();
        $second = $this->existingClaim();
        Claim::factory()->for($this->policy)->for($this->provider, 'provider')->amount('99.00')
            ->create(['treatment_date' => '2026-06-01']);

        $this->getJson("/api/v1/claims/{$second->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.review.possible_duplicates')
            ->assertJsonPath('data.review.possible_duplicates.0.id', $first->id)
            ->assertJsonPath('data.review.possible_duplicates.0.reference', $first->reference)
            ->assertJsonPath('data.review.possible_duplicates.0.status', 'pending')
            // Informational only: approval is still available.
            ->assertJsonPath('data.review.can_approve', true);
    }

    public function test_a_claim_without_matches_has_an_empty_list(): void
    {
        $claim = $this->existingClaim();

        $this->getJson("/api/v1/claims/{$claim->id}")->assertJsonPath('data.review.possible_duplicates', []);
    }

    /**
     * An existing pending claim for 1,500.00 at Cairo Medical Center on 1 June.
     */
    private function existingClaim(): Claim
    {
        return Claim::factory()->for($this->policy)->for($this->provider, 'provider')->amount('1500.00')
            ->create(['treatment_date' => '2026-06-01']);
    }

    /**
     * Ask the API for possible duplicates of a claim about to be submitted.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function check(array $overrides = []): TestResponse
    {
        return $this->getJson('/api/v1/claims/possible-duplicates?'.http_build_query($this->payload($overrides)));
    }

    /**
     * The fields of a submission that matches the existing claim.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'member_id' => $this->member->id,
            'provider_name' => 'Cairo Medical Center',
            'treatment_date' => '2026-06-01',
            'amount' => '1500.00',
        ];
    }
}
