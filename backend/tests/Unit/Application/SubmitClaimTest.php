<?php

namespace Tests\Unit\Application;

use App\Application\Actions\SubmitClaim;
use App\Application\DTOs\SubmitClaimData;
use App\Domain\Claims\Contracts\ClaimRepository;
use App\Domain\Claims\Exceptions\TreatmentDateInFutureException;
use App\Domain\Claims\Exceptions\TreatmentNotCoveredException;
use App\Domain\Claims\Models\Claim;
use App\Domain\Policies\Contracts\PolicyRepository;
use App\Domain\Policies\Models\Policy;
use App\Domain\Providers\Contracts\HealthcareProviderRepository;
use App\Domain\Providers\Models\HealthcareProvider;
use App\Domain\Shared\ValueObjects\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Mockery;
use Mockery\MockInterface;
use Tests\Support\FixedCalendar;
use Tests\Support\ImmediateTransactionManager;
use Tests\TestCase;

/**
 * The claim submission use case, with every collaborator replaced by a double.
 */
class SubmitClaimTest extends TestCase
{
    private PolicyRepository&MockInterface $policies;

    private HealthcareProviderRepository&MockInterface $providers;

    private ClaimRepository&MockInterface $claims;

    private ImmediateTransactionManager $transactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policies = Mockery::mock(PolicyRepository::class);
        $this->providers = Mockery::mock(HealthcareProviderRepository::class);
        $this->claims = Mockery::mock(ClaimRepository::class);
        $this->transactions = new ImmediateTransactionManager;
    }

    public function test_it_stores_a_pending_claim_against_the_policy_covering_the_treatment_date(): void
    {
        $policy = new Policy(['annual_limit' => '10000.00']);
        $provider = new HealthcareProvider(['name' => 'Cairo Medical Center']);
        $stored = new Claim;

        $this->policies->shouldReceive('findCovering')
            ->once()
            ->with(7, Mockery::on(fn (CarbonInterface $date) => $date->toDateString() === '2026-03-10'))
            ->andReturn($policy);
        $this->providers->shouldReceive('findOrCreateByName')->once()->with('Cairo Medical Center')->andReturn($provider);
        $this->claims->shouldReceive('createPending')
            ->once()
            ->with(
                $policy,
                $provider,
                Mockery::on(fn (CarbonInterface $date) => $date->toDateString() === '2026-03-10'),
                Mockery::on(fn (Money $amount) => $amount->toString() === '250.75'),
            )
            ->andReturn($stored);

        $result = $this->action(today: '2026-06-15')->execute($this->data('2026-03-10', '250.75'));

        $this->assertSame($stored, $result);
        $this->assertSame(1, $this->transactions->runs);
    }

    public function test_treatment_today_is_accepted(): void
    {
        $this->expectSuccessfulSubmission();

        $this->action(today: '2026-06-15')->execute($this->data('2026-06-15'));

        $this->assertSame(1, $this->transactions->runs);
    }

    public function test_treatment_tomorrow_is_refused_before_anything_is_looked_up(): void
    {
        $this->policies->shouldNotReceive('findCovering');
        $this->claims->shouldNotReceive('createPending');

        try {
            $this->action(today: '2026-06-15')->execute($this->data('2026-06-16'));
            $this->fail('A future treatment date was accepted.');
        } catch (TreatmentDateInFutureException $exception) {
            $this->assertSame('treatment_date_in_future', $exception->errorCode());
            $this->assertSame(422, $exception->httpStatus());
            $this->assertSame(['treatment_date' => '2026-06-16', 'today' => '2026-06-15'], $exception->details());
            $this->assertArrayHasKey('treatment_date', $exception->fieldErrors());
        }

        $this->assertSame(0, $this->transactions->runs);
    }

    public function test_treatment_outside_every_coverage_period_is_refused(): void
    {
        $this->policies->shouldReceive('findCovering')->once()->andReturnNull();
        $this->providers->shouldNotReceive('findOrCreateByName');
        $this->claims->shouldNotReceive('createPending');

        try {
            $this->action(today: '2026-06-15')->execute($this->data('2025-12-31'));
            $this->fail('An uncovered treatment date was accepted.');
        } catch (TreatmentNotCoveredException $exception) {
            $this->assertSame('treatment_not_covered', $exception->errorCode());
            $this->assertSame(422, $exception->httpStatus());
            $this->assertSame(['treatment_date' => '2025-12-31'], $exception->details());
            $this->assertArrayHasKey('treatment_date', $exception->fieldErrors());
        }

        $this->assertSame(0, $this->transactions->runs);
    }

    public function test_the_remaining_benefit_is_never_consulted_on_submission(): void
    {
        $this->expectSuccessfulSubmission();
        $this->policies->shouldNotReceive('benefitSummary');

        $this->action(today: '2026-06-15')->execute($this->data('2026-06-01', '9999999999.99'));

        $this->assertSame(1, $this->transactions->runs);
    }

    /**
     * Let the repositories accept any submission.
     */
    private function expectSuccessfulSubmission(): void
    {
        $this->policies->shouldReceive('findCovering')->once()->andReturn(new Policy);
        $this->providers->shouldReceive('findOrCreateByName')->once()->andReturn(new HealthcareProvider);
        $this->claims->shouldReceive('createPending')->once()->andReturn(new Claim);
    }

    /**
     * The action under test with the calendar frozen on the given day.
     */
    private function action(string $today): SubmitClaim
    {
        return new SubmitClaim(
            $this->policies,
            $this->providers,
            $this->claims,
            new FixedCalendar($today.' 12:00:00'),
            $this->transactions,
        );
    }

    /**
     * Submission data for member 7.
     */
    private function data(string $treatmentDate, string $amount = '100.00'): SubmitClaimData
    {
        return new SubmitClaimData(
            memberId: 7,
            providerName: 'Cairo Medical Center',
            treatmentDate: CarbonImmutable::parse($treatmentDate),
            amount: Money::of($amount),
        );
    }
}
