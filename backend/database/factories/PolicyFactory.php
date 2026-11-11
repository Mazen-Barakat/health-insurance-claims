<?php

namespace Database\Factories;

use App\Domain\Members\Models\Member;
use App\Domain\Policies\Models\Policy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds policies. By default a policy covers the current calendar year.
 *
 * @extends Factory<Policy>
 */
class PolicyFactory extends Factory
{
    /**
     * The model this factory creates.
     *
     * @var class-string<Policy>
     */
    protected $model = Policy::class;

    /**
     * Default attribute values.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = (int) now()->format('Y');

        return [
            'member_id' => Member::factory(),
            'policy_number' => 'POL-'.fake()->unique()->numerify('########'),
            'coverage_start' => sprintf('%d-01-01', $year),
            'coverage_end' => sprintf('%d-12-31', $year),
            'annual_limit' => '10000.00',
        ];
    }

    /**
     * Cover the given calendar year instead of the current one.
     */
    public function forYear(int $year): static
    {
        return $this->state(fn (): array => [
            'coverage_start' => sprintf('%d-01-01', $year),
            'coverage_end' => sprintf('%d-12-31', $year),
        ]);
    }

    /**
     * Set the annual reimbursement limit.
     */
    public function withLimit(string $limit): static
    {
        return $this->state(fn (): array => ['annual_limit' => $limit]);
    }
}
