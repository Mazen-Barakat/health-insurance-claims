<?php

namespace Tests\Unit\Domain;

use App\Domain\Policies\ValueObjects\BenefitSummary;
use App\Domain\Shared\ValueObjects\Money;
use PHPUnit\Framework\TestCase;

/**
 * Remaining benefit = annual limit - approved claims.
 */
class BenefitSummaryTest extends TestCase
{
    public function test_remaining_benefit_is_the_limit_minus_approved_claims(): void
    {
        $summary = $this->summary(limit: '10000', approved: '6000');

        $this->assertSame('4000.00', $summary->remaining()->toString());
    }

    public function test_pending_claims_do_not_reduce_the_remaining_benefit(): void
    {
        $summary = $this->summary(limit: '10000', approved: '6000', pending: '5000');

        $this->assertSame('4000.00', $summary->remaining()->toString());
    }

    public function test_an_unused_policy_has_its_full_limit_remaining(): void
    {
        $this->assertSame('10000.00', $this->summary(limit: '10000')->remaining()->toString());
    }

    public function test_a_claim_smaller_than_the_remaining_benefit_is_covered(): void
    {
        $this->assertTrue($this->summary(limit: '10000', approved: '6000')->canCover(Money::of('3999.99')));
    }

    public function test_a_claim_exactly_equal_to_the_remaining_benefit_is_covered(): void
    {
        $this->assertTrue($this->summary(limit: '10000', approved: '6000')->canCover(Money::of('4000.00')));
    }

    public function test_a_claim_one_cent_above_the_remaining_benefit_is_not_covered(): void
    {
        $this->assertFalse($this->summary(limit: '10000', approved: '6000')->canCover(Money::of('4000.01')));
    }

    public function test_nothing_is_covered_once_the_limit_is_used_up(): void
    {
        $summary = $this->summary(limit: '5000', approved: '5000');

        $this->assertTrue($summary->remaining()->isZero());
        $this->assertFalse($summary->canCover(Money::of('0.01')));
    }

    public function test_used_percentage_reflects_approved_claims_only(): void
    {
        $this->assertSame(60.0, $this->summary(limit: '10000', approved: '6000', pending: '4000')->usedPercentage());
        $this->assertSame(0.0, $this->summary(limit: '10000')->usedPercentage());
        $this->assertSame(100.0, $this->summary(limit: '5000', approved: '5000')->usedPercentage());
    }

    /**
     * Build a summary from decimal strings.
     */
    private function summary(string $limit, string $approved = '0', string $pending = '0'): BenefitSummary
    {
        return new BenefitSummary(Money::of($limit), Money::of($approved), Money::of($pending));
    }
}
