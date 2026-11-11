<?php

namespace Tests\Unit\Domain;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Exceptions\ClaimAlreadyDecidedException;
use App\Domain\Claims\Exceptions\InsufficientBenefitException;
use App\Domain\Claims\Models\Claim;
use App\Domain\Claims\Services\ApprovalPolicy;
use App\Domain\Policies\ValueObjects\BenefitSummary;
use App\Domain\Shared\ValueObjects\Money;
use Tests\TestCase;

/**
 * When may a claim be approved?
 */
class ApprovalPolicyTest extends TestCase
{
    public function test_a_pending_claim_within_the_remaining_benefit_is_approvable(): void
    {
        $this->assertNull(
            (new ApprovalPolicy)->obstacle($this->claim('3999.99'), $this->benefit('10000', '6000'))
        );
    }

    public function test_a_pending_claim_exactly_equal_to_the_remaining_benefit_is_approvable(): void
    {
        $this->assertNull(
            (new ApprovalPolicy)->obstacle($this->claim('4000.00'), $this->benefit('10000', '6000'))
        );
    }

    public function test_a_claim_exceeding_the_remaining_benefit_is_blocked_with_an_explanation(): void
    {
        $obstacle = (new ApprovalPolicy)->obstacle($this->claim('5000.00'), $this->benefit('10000', '6000'));

        $this->assertInstanceOf(InsufficientBenefitException::class, $obstacle);
        $this->assertSame('insufficient_benefit', $obstacle->errorCode());
        $this->assertSame(422, $obstacle->httpStatus());
        $this->assertSame(
            'Approval is unavailable: the requested amount (5,000.00) exceeds the remaining benefit (4,000.00) by 1,000.00.',
            $obstacle->getMessage(),
        );
        $this->assertSame([
            'requested_amount' => '5000.00',
            'remaining_benefit' => '4000.00',
            'shortfall' => '1000.00',
            'annual_limit' => '10000.00',
            'approved_total' => '6000.00',
        ], $obstacle->details());
    }

    public function test_one_cent_over_the_remaining_benefit_is_blocked(): void
    {
        $obstacle = (new ApprovalPolicy)->obstacle($this->claim('4000.01'), $this->benefit('10000', '6000'));

        $this->assertInstanceOf(InsufficientBenefitException::class, $obstacle);
        $this->assertSame('0.01', $obstacle->details()['shortfall']);
    }

    public function test_pending_claims_of_the_same_policy_do_not_block_approval(): void
    {
        $benefit = new BenefitSummary(Money::of('10000'), Money::of('6000'), Money::of('50000'));

        $this->assertNull((new ApprovalPolicy)->obstacle($this->claim('4000.00'), $benefit));
    }

    public function test_a_decided_claim_is_blocked_even_when_benefit_is_available(): void
    {
        foreach ([ClaimStatus::Approved, ClaimStatus::Rejected] as $status) {
            $claim = $this->claim('1.00');
            $claim->status = $status;

            $obstacle = (new ApprovalPolicy)->obstacle($claim, $this->benefit('10000', '0'));

            $this->assertInstanceOf(ClaimAlreadyDecidedException::class, $obstacle);
        }
    }

    public function test_assert_approvable_throws_the_obstacle(): void
    {
        $this->expectException(InsufficientBenefitException::class);

        (new ApprovalPolicy)->assertApprovable($this->claim('5000.00'), $this->benefit('10000', '6000'));
    }

    public function test_assert_approvable_passes_silently_when_there_is_no_obstacle(): void
    {
        (new ApprovalPolicy)->assertApprovable($this->claim('100.00'), $this->benefit('10000', '6000'));

        $this->addToAssertionCount(1);
    }

    /**
     * A pending claim for the given amount.
     */
    private function claim(string $amount): Claim
    {
        return new Claim(['amount' => $amount]);
    }

    /**
     * A benefit position without pending claims.
     */
    private function benefit(string $limit, string $approved): BenefitSummary
    {
        return new BenefitSummary(Money::of($limit), Money::of($approved), Money::zero());
    }
}
