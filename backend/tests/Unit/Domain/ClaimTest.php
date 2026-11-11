<?php

namespace Tests\Unit\Domain;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Exceptions\ClaimAlreadyDecidedException;
use App\Domain\Claims\Models\Claim;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Claim status transitions: Pending -> Approved or Rejected, and nothing else.
 */
class ClaimTest extends TestCase
{
    public function test_a_new_claim_is_pending(): void
    {
        $claim = new Claim;

        $this->assertSame(ClaimStatus::Pending, $claim->status);
        $this->assertTrue($claim->isPending());
    }

    public function test_approving_records_the_decision_and_its_time(): void
    {
        $claim = new Claim;
        $at = CarbonImmutable::parse('2026-06-15 10:30:00');

        $claim->approve($at);

        $this->assertSame(ClaimStatus::Approved, $claim->status);
        $this->assertTrue($at->equalTo($claim->reviewed_at));
        $this->assertNull($claim->rejection_reason);
        $this->assertFalse($claim->isPending());
    }

    public function test_rejecting_records_the_trimmed_reason_and_time(): void
    {
        $claim = new Claim;
        $at = CarbonImmutable::parse('2026-06-15 10:30:00');

        $claim->reject('  Not covered by the policy.  ', $at);

        $this->assertSame(ClaimStatus::Rejected, $claim->status);
        $this->assertSame('Not covered by the policy.', $claim->rejection_reason);
        $this->assertTrue($at->equalTo($claim->reviewed_at));
    }

    public function test_rejecting_requires_a_reason(): void
    {
        $claim = new Claim;

        try {
            $claim->reject("  \n ", CarbonImmutable::now());
            $this->fail('A blank rejection reason was accepted.');
        } catch (InvalidArgumentException) {
            $this->assertSame(ClaimStatus::Pending, $claim->status);
            $this->assertNull($claim->reviewed_at);
        }
    }

    public function test_an_approved_claim_cannot_be_approved_again(): void
    {
        $claim = $this->decided(ClaimStatus::Approved);

        $this->expectException(ClaimAlreadyDecidedException::class);
        $this->expectExceptionMessage('This claim has already been approved and can no longer be changed.');

        $claim->approve(CarbonImmutable::now());
    }

    public function test_an_approved_claim_cannot_be_rejected(): void
    {
        $claim = $this->decided(ClaimStatus::Approved);

        try {
            $claim->reject('Changed my mind.', CarbonImmutable::now());
            $this->fail('An approved claim was rejected.');
        } catch (ClaimAlreadyDecidedException) {
            $this->assertSame(ClaimStatus::Approved, $claim->status);
            $this->assertNull($claim->rejection_reason);
        }
    }

    public function test_a_rejected_claim_cannot_be_approved(): void
    {
        $claim = $this->decided(ClaimStatus::Rejected, 'Duplicate claim.');

        try {
            $claim->approve(CarbonImmutable::now());
            $this->fail('A rejected claim was approved.');
        } catch (ClaimAlreadyDecidedException $exception) {
            $this->assertSame(ClaimStatus::Rejected, $claim->status);
            $this->assertSame('Duplicate claim.', $claim->rejection_reason);
            $this->assertSame('This claim has already been rejected and can no longer be changed.', $exception->getMessage());
        }
    }

    public function test_a_rejected_claim_cannot_be_rejected_again(): void
    {
        $claim = $this->decided(ClaimStatus::Rejected, 'Duplicate claim.');

        try {
            $claim->reject('Another reason.', CarbonImmutable::now());
            $this->fail('A rejected claim was rejected again.');
        } catch (ClaimAlreadyDecidedException $exception) {
            $this->assertSame('Duplicate claim.', $claim->rejection_reason);
            $this->assertSame('claim_already_decided', $exception->errorCode());
            $this->assertSame(409, $exception->httpStatus());
            $this->assertSame('rejected', $exception->details()['status']);
        }
    }

    public function test_the_reference_is_derived_from_the_id(): void
    {
        $claim = new Claim;
        $claim->id = 42;

        $this->assertSame('CLM-000042', $claim->reference);
    }

    /**
     * A claim that already carries a final decision.
     */
    private function decided(ClaimStatus $status, ?string $reason = null): Claim
    {
        $claim = new Claim;
        $claim->status = $status;
        $claim->rejection_reason = $reason;
        $claim->reviewed_at = CarbonImmutable::parse('2026-05-01 08:00:00');

        return $claim;
    }
}
