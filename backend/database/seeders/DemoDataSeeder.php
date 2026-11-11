<?php

namespace Database\Seeders;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Models\Claim;
use App\Domain\Members\Models\Member;
use App\Domain\Policies\Models\Policy;
use App\Domain\Providers\Models\HealthcareProvider;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Fictional members, policies, providers and claims for demonstration.
 *
 * Coverage periods are anchored to the calendar year in which the seeder runs
 * and treatment dates are spread over the days elapsed so far, so the data is
 * valid (never in the future, always within coverage) whenever it is seeded.
 *
 * Scenarios covered:
 *  - MBR-100001: untouched 10,000 limit, ready for the brief's example flow.
 *  - MBR-100004: a pending claim larger than the remaining benefit (approval
 *    unavailable) and one exactly equal to it (approval allowed).
 *  - MBR-100006: annual limit fully used.
 *  - MBR-100007: only an expired policy, so no claim can be submitted today.
 */
class DemoDataSeeder extends Seeder
{
    /**
     * Healthcare provider names, referenced by index in the claim definitions.
     *
     * @var list<string>
     */
    private const PROVIDERS = [
        'Cairo Medical Center',
        'Nile Valley Hospital',
        'Alexandria Family Clinic',
        'Delta Dental Care',
        'Giza Heart Institute',
        'Maadi Physiotherapy Center',
        'Heliopolis Eye Clinic',
        'Zamalek Diagnostic Laboratory',
    ];

    /**
     * Member definitions.
     *
     * Each claim is [provider index, position in the period (0-100), amount,
     * status, rejection reason]. "current" claims belong to this year's policy,
     * "previous" claims to last year's.
     *
     * @var list<array<string, mixed>>
     */
    private const MEMBERS = [
        [
            'number' => 'MBR-100001',
            'name' => 'Layla Hassan',
            'born' => '1988-03-14',
            'current_limit' => '10000.00',
            'previous_limit' => null,
            'current' => [],
            'previous' => [],
        ],
        [
            'number' => 'MBR-100002',
            'name' => 'Omar Farouk',
            'born' => '1975-11-02',
            'current_limit' => '25000.00',
            'previous_limit' => '20000.00',
            'current' => [
                [0, 12, '4200.00', 'approved', null],
                [3, 35, '1850.00', 'approved', null],
                [5, 58, '900.00', 'rejected', 'Physiotherapy sessions exceed the number covered by the policy.'],
                [1, 88, '3000.00', 'pending', null],
            ],
            'previous' => [
                [0, 20, '6500.00', 'approved', null],
                [6, 70, '1200.50', 'approved', null],
            ],
        ],
        [
            'number' => 'MBR-100003',
            'name' => 'Nour El-Sayed',
            'born' => '1992-07-23',
            'current_limit' => '50000.00',
            'previous_limit' => null,
            'current' => [
                [4, 8, '12500.00', 'approved', null],
                [7, 30, '7300.50', 'approved', null],
                [2, 76, '2750.75', 'pending', null],
                [1, 92, '18000.00', 'pending', null],
            ],
            'previous' => [],
        ],
        [
            'number' => 'MBR-100004',
            'name' => 'Youssef Mansour',
            'born' => '1969-01-30',
            'current_limit' => '15000.00',
            'previous_limit' => null,
            'current' => [
                [1, 10, '9000.00', 'approved', null],
                [4, 42, '4500.00', 'approved', null],
                [0, 85, '2000.00', 'pending', null],
                [7, 90, '1500.00', 'pending', null],
            ],
            'previous' => [],
        ],
        [
            'number' => 'MBR-100005',
            'name' => 'Mariam Abdelrahman',
            'born' => '1983-09-05',
            'current_limit' => '75000.00',
            'previous_limit' => '60000.00',
            'current' => [
                [1, 5, '22400.00', 'approved', null],
                [6, 25, '3150.25', 'approved', null],
                [3, 40, '780.00', 'rejected', 'Cosmetic dental work is excluded from coverage.'],
                [2, 62, '1420.00', 'approved', null],
                [5, 80, '2600.00', 'pending', null],
                [0, 94, '5100.40', 'pending', null],
            ],
            'previous' => [
                [4, 15, '31000.00', 'approved', null],
                [7, 55, '940.00', 'rejected', 'Duplicate of a claim that was already reimbursed.'],
                [2, 82, '2275.00', 'approved', null],
            ],
        ],
        [
            'number' => 'MBR-100006',
            'name' => 'Karim Nabil',
            'born' => '1996-12-18',
            'current_limit' => '5000.00',
            'previous_limit' => null,
            'current' => [
                [2, 18, '3200.00', 'approved', null],
                [3, 45, '1800.00', 'approved', null],
                [6, 66, '650.00', 'rejected', 'Annual benefit limit has been reached.'],
                [2, 89, '350.00', 'pending', null],
            ],
            'previous' => [],
        ],
        [
            'number' => 'MBR-100007',
            'name' => 'Hana Mostafa',
            'born' => '1990-05-09',
            'current_limit' => null,
            'previous_limit' => '20000.00',
            'current' => [],
            'previous' => [
                [0, 33, '4800.00', 'approved', null],
                [5, 68, '1100.00', 'approved', null],
            ],
        ],
    ];

    /**
     * Insert the demo data atomically.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $now = CarbonImmutable::now();
            $year = $now->year;

            $providers = array_map(
                fn (string $name): HealthcareProvider => HealthcareProvider::create(['name' => $name]),
                self::PROVIDERS,
            );

            foreach (self::MEMBERS as $definition) {
                $member = Member::create([
                    'member_number' => $definition['number'],
                    'full_name' => $definition['name'],
                    'date_of_birth' => $definition['born'],
                    'email' => strtolower(str_replace([' ', '-'], ['.', ''], $definition['name'])).'@example.com',
                ]);

                $periods = [
                    [$year - 1, $definition['previous_limit'], $definition['previous']],
                    [$year, $definition['current_limit'], $definition['current']],
                ];

                foreach ($periods as [$periodYear, $limit, $claims]) {
                    if ($limit === null) {
                        continue;
                    }

                    $policy = Policy::create([
                        'member_id' => $member->id,
                        'policy_number' => sprintf('POL-%d-%s', $periodYear, substr($definition['number'], 4)),
                        'coverage_start' => sprintf('%d-01-01', $periodYear),
                        'coverage_end' => sprintf('%d-12-31', $periodYear),
                        'annual_limit' => $limit,
                    ]);

                    foreach ($claims as $claim) {
                        $this->createClaim($policy, $providers, $claim, $now);
                    }
                }
            }
        });
    }

    /**
     * Create one claim with realistic submission and decision timestamps.
     *
     * @param  list<HealthcareProvider>  $providers
     * @param  array{0: int, 1: int, 2: string, 3: string, 4: string|null}  $definition
     */
    private function createClaim(Policy $policy, array $providers, array $definition, CarbonImmutable $now): void
    {
        [$providerIndex, $position, $amount, $status, $reason] = $definition;

        $start = CarbonImmutable::parse($policy->coverage_start->toDateString());
        $end = CarbonImmutable::parse($policy->coverage_end->toDateString());

        // Spread dates across the part of the coverage period that has already passed.
        $lastUsableDay = $end->lessThan($now) ? $end : $now->startOfDay();
        $elapsedDays = max(0, (int) $start->diffInDays($lastUsableDay));
        $treatmentDate = $start->addDays(intdiv($elapsedDays * $position, 100));

        $submittedAt = $this->notAfter($treatmentDate->addDays(2)->setTime(9 + $position % 8, 15), $now);
        $reviewedAt = $status === ClaimStatus::Pending->value
            ? null
            : $this->notAfter($submittedAt->addDays(1)->addHours(3), $now);

        $model = new Claim([
            'policy_id' => $policy->id,
            'healthcare_provider_id' => $providers[$providerIndex]->id,
            'treatment_date' => $treatmentDate->toDateString(),
            'amount' => $amount,
            'status' => $status,
            'rejection_reason' => $reason,
            'reviewed_at' => $reviewedAt,
        ]);
        $model->created_at = $submittedAt;
        $model->updated_at = $reviewedAt ?? $submittedAt;
        $model->save();
    }

    /**
     * Clamp a timestamp so it never lies in the future.
     */
    private function notAfter(CarbonImmutable $moment, CarbonImmutable $limit): CarbonImmutable
    {
        return $moment->greaterThan($limit) ? $limit : $moment;
    }
}
