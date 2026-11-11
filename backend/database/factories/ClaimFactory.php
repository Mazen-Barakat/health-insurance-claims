<?php

namespace Database\Factories;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Models\Claim;
use App\Domain\Policies\Models\Policy;
use App\Domain\Providers\Models\HealthcareProvider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds claims. By default a claim is Pending and dated on the first day
 * of its policy's coverage, which is always a valid treatment date.
 *
 * @extends Factory<Claim>
 */
class ClaimFactory extends Factory
{
    /**
     * The model this factory creates.
     *
     * @var class-string<Claim>
     */
    protected $model = Claim::class;

    /**
     * Default attribute values.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'policy_id' => Policy::factory(),
            'healthcare_provider_id' => HealthcareProvider::factory(),
            'treatment_date' => fn (array $attributes): string => Policy::query()
                ->findOrFail($attributes['policy_id'])
                ->coverage_start
                ->toDateString(),
            'amount' => '100.00',
            'status' => ClaimStatus::Pending,
            'rejection_reason' => null,
            'reviewed_at' => null,
        ];
    }

    /**
     * Set the requested reimbursement amount.
     */
    public function amount(string $amount): static
    {
        return $this->state(fn (): array => ['amount' => $amount]);
    }

    /**
     * Mark the claim as approved.
     */
    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => ClaimStatus::Approved,
            'rejection_reason' => null,
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Mark the claim as rejected with a reason.
     */
    public function rejected(string $reason = 'Treatment is not covered by the policy.'): static
    {
        return $this->state(fn (): array => [
            'status' => ClaimStatus::Rejected,
            'rejection_reason' => $reason,
            'reviewed_at' => now(),
        ]);
    }
}
