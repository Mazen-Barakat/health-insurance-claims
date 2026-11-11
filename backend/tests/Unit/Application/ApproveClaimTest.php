<?php

namespace Tests\Unit\Application;

use App\Application\Actions\ApproveClaim;
use App\Domain\Claims\Contracts\ClaimRepository;
use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Exceptions\ClaimAlreadyDecidedException;
use App\Domain\Claims\Exceptions\InsufficientBenefitException;
use App\Domain\Claims\Models\Claim;
use App\Domain\Claims\Services\ApprovalPolicy;
use App\Domain\Policies\Contracts\PolicyRepository;
use App\Domain\Policies\Models\Policy;
use App\Domain\Policies\ValueObjects\BenefitSummary;
use App\Domain\Shared\ValueObjects\Money;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Mockery;
use Mockery\MockInterface;
use Tests\Support\FixedCalendar;
use Tests\Support\ImmediateTransactionManager;
use Tests\Support\RecordingDecisionLog;
use Tests\TestCase;

/**
 * The approval use case, with repositories replaced by doubles.
 */
class ApproveClaimTest extends TestCase
{
    private ClaimRepository&MockInterface $claims;

    private PolicyRepository&MockInterface $policies;

    private ImmediateTransactionManager $transactions;

    private RecordingDecisionLog $decisions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->claims = Mockery::mock(ClaimRepository::class);
        $this->policies = Mockery::mock(PolicyRepository::class);
        $this->transactions = new ImmediateTransactionManager;
        $this->decisions = new RecordingDecisionLog;
    }

    public function test_it_approves_a_pending_claim_that_fits_the_remaining_benefit(): void
    {
        $claim = new Claim(['amount' => '4000.00']);
        $this->expectLocksFor($claim, $this->benefit('10000', '6000'));
        $this->claims->shouldReceive('save')->once()->with($claim);

        $result = $this->action()->execute(15);

        $this->assertSame($claim, $result);
        $this->assertSame(ClaimStatus::Approved, $claim->status);
        $this->assertSame('2026-06-15 10:00:00', $claim->reviewed_at->format('Y-m-d H:i:s'));
        $this->assertSame(1, $this->transactions->runs);
        // Logged with the benefit as it was when the approval was decided.
        $this->assertSame([['approved', null, '4000.00']], $this->decisions->events);
    }

    public function test_it_locks_the_policy_before_the_claim_and_totals_under_the_lock(): void
    {
        $policy = new Policy(['annual_limit' => '10000.00']);
        $claim = new Claim(['amount' => '100.00']);

        $this->policies->shouldReceive('lockForClaim')->once()->with(15)->andReturn($policy)->globally()->ordered();
        $this->claims->shouldReceive('lockById')->once()->with(15)->andReturn($claim)->globally()->ordered();
        $this->policies->shouldReceive('lockedBenefitSummary')->once()->with($policy)
            ->andReturn($this->benefit('10000', '0'))->globally()->ordered();
        $this->claims->shouldReceive('save')->once()->globally()->ordered();

        // The display-only total must never be used to decide an approval.
        $this->policies->shouldNotReceive('benefitSummary');

        $this->action()->execute(15);
    }

    public function test_it_refuses_a_claim_that_exceeds_the_remaining_benefit_and_saves_nothing(): void
    {
        $claim = new Claim(['amount' => '5000.00']);
        $this->expectLocksFor($claim, $this->benefit('10000', '6000'));
        $this->claims->shouldNotReceive('save');

        try {
            $this->action()->execute(15);
            $this->fail('A claim exceeding the remaining benefit was approved.');
        } catch (InsufficientBenefitException $exception) {
            $this->assertSame('4000.00', $exception->details()['remaining_benefit']);
            $this->assertSame(ClaimStatus::Pending, $claim->status);
            $this->assertNull($claim->reviewed_at);
            $this->assertSame([['approve refused', 15, 'insufficient_benefit']], $this->decisions->events);
        }
    }

    public function test_it_refuses_a_claim_that_is_already_approved(): void
    {
        $claim = new Claim(['amount' => '100.00']);
        $claim->status = ClaimStatus::Approved;
        $this->expectLocksFor($claim, $this->benefit('10000', '100'));
        $this->claims->shouldNotReceive('save');

        $this->expectException(ClaimAlreadyDecidedException::class);

        $this->action()->execute(15);
    }

    public function test_it_refuses_a_claim_that_is_already_rejected(): void
    {
        $claim = new Claim(['amount' => '100.00']);
        $claim->status = ClaimStatus::Rejected;
        $this->expectLocksFor($claim, $this->benefit('10000', '0'));
        $this->claims->shouldNotReceive('save');

        $this->expectException(ClaimAlreadyDecidedException::class);

        $this->action()->execute(15);
    }

    public function test_an_unknown_claim_is_reported_as_not_found(): void
    {
        $this->policies->shouldReceive('lockForClaim')->once()->andThrow(new ModelNotFoundException);
        $this->claims->shouldNotReceive('lockById');
        $this->claims->shouldNotReceive('save');

        try {
            $this->action()->execute(999);
            $this->fail('An unknown claim was approved.');
        } catch (ModelNotFoundException) {
            // A missing claim is not a decision, so nothing is logged.
            $this->assertSame([], $this->decisions->events);
        }
    }

    /**
     * Let the repositories hand out the given claim and benefit position.
     */
    private function expectLocksFor(Claim $claim, BenefitSummary $benefit): void
    {
        $policy = new Policy(['annual_limit' => $benefit->annualLimit->toString()]);

        $this->policies->shouldReceive('lockForClaim')->once()->andReturn($policy);
        $this->claims->shouldReceive('lockById')->once()->andReturn($claim);
        $this->policies->shouldReceive('lockedBenefitSummary')->once()->with($policy)->andReturn($benefit);
    }

    /**
     * The action under test at a fixed moment.
     */
    private function action(): ApproveClaim
    {
        return new ApproveClaim(
            $this->claims,
            $this->policies,
            new ApprovalPolicy,
            new FixedCalendar('2026-06-15 10:00:00'),
            $this->transactions,
            $this->decisions,
        );
    }

    /**
     * A benefit position without pending claims.
     */
    private function benefit(string $limit, string $approved): BenefitSummary
    {
        return new BenefitSummary(Money::of($limit), Money::of($approved), Money::zero());
    }
}
