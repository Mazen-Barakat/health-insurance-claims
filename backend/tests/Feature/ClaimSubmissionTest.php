<?php

namespace Tests\Feature;

use App\Domain\Claims\Models\Claim;
use App\Domain\Members\Models\Member;
use App\Domain\Policies\Models\Policy;
use App\Domain\Providers\Models\HealthcareProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Submit a claim: member, provider, treatment date and requested amount.
 */
class ClaimSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    private Policy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        // Noon in Cairo on 15 June 2026.
        $this->travelTo('2026-06-15 09:00:00');

        $this->member = Member::factory()->create(['member_number' => 'MBR-100001', 'full_name' => 'Layla Hassan']);
        $this->policy = Policy::factory()->for($this->member)->withLimit('10000.00')->create();
    }

    public function test_a_valid_claim_is_stored_as_pending(): void
    {
        $response = $this->submit([
            'provider_name' => 'Cairo Medical Center',
            'treatment_date' => '2026-03-10',
            'amount' => '1250.50',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.status_label', 'Pending')
            ->assertJsonPath('data.amount', '1250.50')
            ->assertJsonPath('data.treatment_date', '2026-03-10')
            ->assertJsonPath('data.provider.name', 'Cairo Medical Center')
            ->assertJsonPath('data.member.member_number', 'MBR-100001')
            ->assertJsonPath('data.policy.id', $this->policy->id)
            ->assertJsonPath('data.rejection_reason', null)
            ->assertJsonPath('data.reviewed_at', null)
            ->assertJsonPath('data.submitted_at', '2026-06-15T09:00:00Z');

        $claim = Claim::query()->sole();
        $this->assertSame(sprintf('CLM-%06d', $claim->id), $response->json('data.reference'));
        $this->assertDatabaseHas('claims', [
            'id' => $claim->id,
            'policy_id' => $this->policy->id,
            'status' => 'pending',
            'amount' => '1250.50',
            'reviewed_at' => null,
        ]);
    }

    public function test_a_client_cannot_choose_the_initial_status(): void
    {
        $this->submit(['status' => 'approved', 'reviewed_at' => '2026-06-01 00:00:00'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $this->assertSame('pending', Claim::query()->sole()->status->value);
    }

    // ---------------------------------------------------------------------
    // Required information
    // ---------------------------------------------------------------------

    public function test_all_fields_are_required(): void
    {
        $this->postJson('/api/v1/claims', [])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonPath('errors.member_id.0', 'Please select a member.')
            ->assertJsonPath('errors.provider_name.0', 'Please enter the healthcare provider.')
            ->assertJsonPath('errors.treatment_date.0', 'Please enter the treatment date.')
            ->assertJsonPath('errors.amount.0', 'Please enter the requested amount.');

        $this->assertDatabaseCount('claims', 0);
    }

    public function test_empty_and_blank_strings_count_as_missing(): void
    {
        $this->postJson('/api/v1/claims', [
            'member_id' => '',
            'provider_name' => '   ',
            'treatment_date' => '',
            'amount' => ' ',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['member_id', 'provider_name', 'treatment_date', 'amount']);

        $this->assertDatabaseCount('claims', 0);
    }

    public function test_null_values_count_as_missing(): void
    {
        $this->postJson('/api/v1/claims', [
            'member_id' => null,
            'provider_name' => null,
            'treatment_date' => null,
            'amount' => null,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['member_id', 'provider_name', 'treatment_date', 'amount']);
    }

    public function test_an_unknown_member_is_rejected(): void
    {
        $this->submit(['member_id' => 999999])
            ->assertUnprocessable()
            ->assertJsonPath('errors.member_id.0', 'The selected member does not exist.');
    }

    public function test_an_archived_member_is_rejected(): void
    {
        $this->member->delete();

        $this->submit()->assertUnprocessable()->assertJsonValidationErrors('member_id');
    }

    public function test_a_provider_name_longer_than_the_column_is_rejected(): void
    {
        $this->submit(['provider_name' => str_repeat('a', 256)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('provider_name');

        $this->submit(['provider_name' => str_repeat('a', 255)])->assertCreated();
    }

    // ---------------------------------------------------------------------
    // Amounts
    // ---------------------------------------------------------------------

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function invalidAmounts(): array
    {
        return [
            'negative' => ['-100.00', 'The amount must be greater than zero.'],
            'zero' => ['0', 'The amount must be greater than zero.'],
            'zero with decimals' => ['0.00', 'The amount must be greater than zero.'],
            'three decimal places' => ['100.123', 'The amount cannot have more than two decimal places.'],
            'three decimal places as a number' => [100.125, 'The amount cannot have more than two decimal places.'],
            'extremely large' => ['99999999999999999999.99', 'The amount cannot exceed 9,999,999,999.99.'],
            'just above the maximum' => ['10000000000', 'The amount cannot exceed 9,999,999,999.99.'],
            'not a number' => ['abc', 'The amount must be a number.'],
            'scientific notation' => ['1e5', 'The amount must be a number.'],
            'thousands separator' => ['1,000', 'The amount must be a number.'],
        ];
    }

    #[DataProvider('invalidAmounts')]
    public function test_an_invalid_amount_is_rejected(mixed $amount, string $message): void
    {
        $this->submit(['amount' => $amount])
            ->assertUnprocessable()
            ->assertJsonPath('errors.amount.0', $message);

        $this->assertDatabaseCount('claims', 0);
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function validAmounts(): array
    {
        return [
            'exactly two decimals' => ['199.99', '199.99'],
            'one decimal' => ['199.9', '199.90'],
            'whole number' => ['200', '200.00'],
            'one cent' => ['0.01', '0.01'],
            'json integer' => [200, '200.00'],
            'json number with two decimals' => [199.99, '199.99'],
            'largest storable amount' => ['9999999999.99', '9999999999.99'],
        ];
    }

    #[DataProvider('validAmounts')]
    public function test_a_valid_amount_is_stored_exactly(mixed $amount, string $stored): void
    {
        $this->submit(['amount' => $amount])
            ->assertCreated()
            ->assertJsonPath('data.amount', $stored);

        $this->assertDatabaseHas('claims', ['amount' => $stored]);
    }

    // ---------------------------------------------------------------------
    // Eligible treatment dates
    // ---------------------------------------------------------------------

    public function test_treatment_on_the_first_day_of_coverage_is_accepted(): void
    {
        $this->submit(['treatment_date' => '2026-01-01'])->assertCreated();
    }

    public function test_treatment_on_the_last_day_of_coverage_is_accepted(): void
    {
        $this->travelTo('2027-01-05 09:00:00');

        $this->submit(['treatment_date' => '2026-12-31'])
            ->assertCreated()
            ->assertJsonPath('data.policy.id', $this->policy->id);
    }

    public function test_treatment_one_day_before_coverage_starts_is_rejected(): void
    {
        $this->submit(['treatment_date' => '2025-12-31'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'treatment_not_covered')
            ->assertJsonPath('errors.treatment_date.0', "The treatment date is outside the member's coverage period.");

        $this->assertDatabaseCount('claims', 0);
    }

    public function test_treatment_one_day_after_coverage_ends_is_rejected(): void
    {
        $this->travelTo('2027-01-05 09:00:00');

        $this->submit(['treatment_date' => '2027-01-01'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'treatment_not_covered');

        $this->assertDatabaseCount('claims', 0);
    }

    public function test_treatment_today_is_accepted(): void
    {
        $this->submit(['treatment_date' => '2026-06-15'])->assertCreated();
    }

    public function test_treatment_tomorrow_is_rejected(): void
    {
        $this->submit(['treatment_date' => '2026-06-16'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'treatment_date_in_future')
            ->assertJsonPath('errors.treatment_date.0', 'The treatment date cannot be in the future.');

        $this->assertDatabaseCount('claims', 0);
    }

    public function test_today_is_judged_in_the_business_timezone(): void
    {
        // 22:30 UTC on 15 June is already 16 June in Cairo.
        $this->travelTo('2026-06-15 22:30:00');

        $this->submit(['treatment_date' => '2026-06-16'])->assertCreated();
        $this->submit(['treatment_date' => '2026-06-17'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'treatment_date_in_future');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function malformedDates(): array
    {
        return [
            'day first' => ['15/06/2026'],
            'impossible date' => ['2026-02-30'],
            'with time' => ['2026-06-01 10:00:00'],
            'words' => ['yesterday'],
            'missing leading zeros' => ['2026-6-1'],
        ];
    }

    #[DataProvider('malformedDates')]
    public function test_a_malformed_treatment_date_is_rejected(string $date): void
    {
        $this->submit(['treatment_date' => $date])
            ->assertUnprocessable()
            ->assertJsonPath('errors.treatment_date.0', 'The treatment date must be a valid date (YYYY-MM-DD).');
    }

    public function test_a_member_without_any_policy_cannot_submit_a_claim(): void
    {
        $uninsured = Member::factory()->create();

        $this->submit(['member_id' => $uninsured->id])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'treatment_not_covered');
    }

    public function test_a_member_whose_only_policy_has_expired_cannot_claim_for_a_recent_treatment(): void
    {
        $lapsed = Member::factory()->create();
        $expired = Policy::factory()->for($lapsed)->forYear(2025)->create();

        $this->submit(['member_id' => $lapsed->id, 'treatment_date' => '2026-06-01'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'treatment_not_covered');

        // Treatment that took place while the policy was in force is still claimable.
        $this->submit(['member_id' => $lapsed->id, 'treatment_date' => '2025-11-20'])
            ->assertCreated()
            ->assertJsonPath('data.policy.id', $expired->id);
    }

    public function test_the_claim_is_attached_to_the_policy_that_covered_the_treatment_date(): void
    {
        $previous = Policy::factory()->for($this->member)->forYear(2025)->create();

        $this->submit(['treatment_date' => '2025-12-31'])
            ->assertCreated()
            ->assertJsonPath('data.policy.id', $previous->id);

        $this->submit(['treatment_date' => '2026-01-01'])
            ->assertCreated()
            ->assertJsonPath('data.policy.id', $this->policy->id);
    }

    // ---------------------------------------------------------------------
    // Remaining benefit
    // ---------------------------------------------------------------------

    public function test_a_claim_larger_than_the_remaining_benefit_can_still_be_submitted(): void
    {
        Claim::factory()->for($this->policy)->amount('6000.00')->approved()->create();

        $this->submit(['amount' => '5000.00'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');
    }

    public function test_submitting_a_claim_does_not_change_the_remaining_benefit(): void
    {
        $this->submit(['amount' => '6000.00'])->assertCreated();

        $this->getJson("/api/v1/members/{$this->member->id}")
            ->assertJsonPath('data.current_policy.remaining_benefit', '10000.00')
            ->assertJsonPath('data.current_policy.pending_total', '6000.00');
    }

    // ---------------------------------------------------------------------
    // Healthcare providers
    // ---------------------------------------------------------------------

    public function test_an_existing_provider_is_reused_regardless_of_case_and_spacing(): void
    {
        $existing = HealthcareProvider::factory()->create(['name' => 'Cairo Medical Center']);

        $this->submit(['provider_name' => '  cairo   MEDICAL center '])
            ->assertCreated()
            ->assertJsonPath('data.provider.id', $existing->id)
            ->assertJsonPath('data.provider.name', 'Cairo Medical Center');

        $this->assertDatabaseCount('healthcare_providers', 1);
    }

    public function test_a_new_provider_name_creates_a_provider(): void
    {
        $this->submit(['provider_name' => 'Luxor Wellness Clinic'])->assertCreated();

        $this->assertDatabaseHas('healthcare_providers', ['name' => 'Luxor Wellness Clinic']);
    }

    public function test_providers_are_listed_alphabetically(): void
    {
        HealthcareProvider::factory()->create(['name' => 'Nile Valley Hospital']);
        HealthcareProvider::factory()->create(['name' => 'Alexandria Family Clinic']);

        $this->getJson('/api/v1/providers')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Alexandria Family Clinic', 'Nile Valley Hospital']);
    }

    /**
     * Submit a claim for the default member, overriding any field.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function submit(array $overrides = []): TestResponse
    {
        return $this->postJson('/api/v1/claims', $overrides + [
            'member_id' => $this->member->id,
            'provider_name' => 'Cairo Medical Center',
            'treatment_date' => '2026-06-01',
            'amount' => '500.00',
        ]);
    }
}
