<?php

namespace Tests\Unit\Application;

use App\Application\Actions\RejectClaim;
use App\Domain\Claims\Contracts\ClaimRepository;
use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Exceptions\ClaimAlreadyDecidedException;
use App\Domain\Claims\Models\Claim;
use App\Domain\Policies\Contracts\PolicyRepository;
use App\Domain\Policies\Models\Policy;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;
use Mockery;
use Mockery\MockInterface;
use Tests\Support\FixedCalendar;
use Tests\Support\ImmediateTransactionManager;
use Tests\Support\RecordingDecisionLog;
use Tests\TestCase;

/**
 * The rejection use case, with repositories replaced by doubles.
 */
class RejectClaimTest extends TestCase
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

    public function test_it_rejects_a_pending_claim_with_the_reason(): void
    {
        $claim = new Claim(['amount' => '5000.00']);
        $this->policies->shouldReceive('lockForClaim')->once()->with(15)->andReturn(new Policy)->globally()->ordered();
        $this->claims->shouldReceive('lockById')->once()->with(15)->andReturn($claim)->globally()->ordered();
        $this->claims->shouldReceive('save')->once()->with($claim)->globally()->ordered();

        $result = $this->action()->execute(15, 'Exceeds the remaining benefit.');

        $this->assertSame($claim, $result);
        $this->assertSame(ClaimStatus::Rejected, $claim->status);
        $this->assertSame('Exceeds the remaining benefit.', $claim->rejection_reason);
        $this->assertSame('2026-06-15 10:00:00', $claim->reviewed_at->format('Y-m-d H:i:s'));
        $this->assertSame(1, $this->transactions->runs);
        $this->assertSame([['rejected', null, 'Exceeds the remaining benefit.']], $this->decisions->events);
    }

    public function test_rejection_never_depends_on_the_remaining_benefit(): void
    {
        $this->policies->shouldReceive('lockForClaim')->once()->andReturn(new Policy);
        $this->claims->shouldReceive('lockById')->once()->andReturn(new Claim(['amount' => '999999.00']));
        $this->claims->shouldReceive('save')->once();
        $this->policies->shouldNotReceive('benefitSummary');
        $this->policies->shouldNotReceive('lockedBenefitSummary');

        $this->action()->execute(15, 'Not covered.');
    }

    public function test_it_refuses_a_claim_that_is_already_approved(): void
    {
        $this->expectDecidedClaim(ClaimStatus::Approved);

        try {
            $this->action()->execute(15, 'Too late.');
            $this->fail('An approved claim was rejected.');
        } catch (ClaimAlreadyDecidedException) {
            $this->assertSame([['reject refused', 15, 'claim_already_decided']], $this->decisions->events);
        }
    }

    public function test_it_refuses_a_claim_that_is_already_rejected(): void
    {
        $this->expectDecidedClaim(ClaimStatus::Rejected);

        $this->expectException(ClaimAlreadyDecidedException::class);

        $this->action()->execute(15, 'A different reason.');
    }

    public function test_a_blank_reason_is_refused_and_nothing_is_saved(): void
    {
        $this->policies->shouldReceive('lockForClaim')->once()->andReturn(new Policy);
        $this->claims->shouldReceive('lockById')->once()->andReturn(new Claim);
        $this->claims->shouldNotReceive('save');

        $this->expectException(InvalidArgumentException::class);

        $this->action()->execute(15, '   ');
    }

    public function test_an_unknown_claim_is_reported_as_not_found(): void
    {
        $this->policies->shouldReceive('lockForClaim')->once()->andThrow(new ModelNotFoundException);
        $this->claims->shouldNotReceive('save');

        $this->expectException(ModelNotFoundException::class);

        $this->action()->execute(999, 'Unknown.');
    }

    /**
     * Let the repositories hand out a claim that already has a decision.
     */
    private function expectDecidedClaim(ClaimStatus $status): void
    {
        $claim = new Claim;
        $claim->status = $status;

        $this->policies->shouldReceive('lockForClaim')->once()->andReturn(new Policy);
        $this->claims->shouldReceive('lockById')->once()->andReturn($claim);
        $this->claims->shouldNotReceive('save');
    }

    /**
     * The action under test at a fixed moment.
     */
    private function action(): RejectClaim
    {
        return new RejectClaim(
            $this->claims,
            $this->policies,
            new FixedCalendar('2026-06-15 10:00:00'),
            $this->transactions,
            $this->decisions,
        );
    }
}
