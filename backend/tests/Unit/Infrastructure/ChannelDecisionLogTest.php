<?php

namespace Tests\Unit\Infrastructure;

use App\Domain\Claims\Exceptions\InsufficientBenefitException;
use App\Domain\Claims\Models\Claim;
use App\Domain\Members\Models\Member;
use App\Domain\Policies\Models\Policy;
use App\Domain\Policies\ValueObjects\BenefitSummary;
use App\Domain\Shared\ValueObjects\Money;
use App\Infrastructure\Logging\ChannelDecisionLog;
use Carbon\CarbonImmutable;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Tests\TestCase;

/**
 * What a decision log entry contains.
 */
class ChannelDecisionLogTest extends TestCase
{
    private TestHandler $handler;

    private ChannelDecisionLog $log;

    protected function setUp(): void
    {
        parent::setUp();

        $this->handler = new TestHandler;
        $this->log = new ChannelDecisionLog(new Logger('decisions', [$this->handler]));
    }

    public function test_an_approval_records_the_benefit_before_and_after(): void
    {
        $claim = $this->claim('6000.00');
        $claim->approve(CarbonImmutable::parse('2026-06-15 10:30:00'));

        $this->log->approved($claim, new BenefitSummary(Money::of('10000'), Money::zero(), Money::of('6000')));

        $record = $this->handler->getRecords()[0];
        $this->assertSame('claim.approved', $record->message);
        $this->assertSame('INFO', $record->level->getName());
        $this->assertSame([
            'claim_id' => 31,
            'reference' => 'CLM-000031',
            'member_number' => 'MBR-100001',
            'policy_number' => 'POL-2026-100001',
            'amount' => '6000.00',
            'decided_at' => '2026-06-15T10:30:00Z',
            'annual_limit' => '10000.00',
            'remaining_before' => '10000.00',
            'remaining_after' => '4000.00',
        ], $record->context);
    }

    public function test_a_rejection_records_the_reason(): void
    {
        $claim = $this->claim('5000.00');
        $claim->reject('Exceeds the remaining benefit.', CarbonImmutable::parse('2026-06-15 10:30:00'));

        $this->log->rejected($claim);

        $record = $this->handler->getRecords()[0];
        $this->assertSame('claim.rejected', $record->message);
        $this->assertSame('Exceeds the remaining benefit.', $record->context['reason']);
        $this->assertSame('CLM-000031', $record->context['reference']);
    }

    public function test_a_refusal_records_the_rule_and_its_details_as_a_warning(): void
    {
        $refusal = new InsufficientBenefitException(
            Money::of('5000'),
            new BenefitSummary(Money::of('10000'), Money::of('6000'), Money::zero()),
        );

        $this->log->refused(31, 'approve', $refusal);

        $record = $this->handler->getRecords()[0];
        $this->assertSame('claim.decision_refused', $record->message);
        $this->assertSame('WARNING', $record->level->getName());
        $this->assertSame(31, $record->context['claim_id']);
        $this->assertSame('approve', $record->context['action']);
        $this->assertSame('insufficient_benefit', $record->context['code']);
        $this->assertSame('1000.00', $record->context['details']['shortfall']);
    }

    /**
     * An in-memory pending claim with its policy and member loaded.
     */
    private function claim(string $amount): Claim
    {
        $policy = new Policy(['policy_number' => 'POL-2026-100001']);
        $policy->setRelation('member', new Member(['member_number' => 'MBR-100001']));

        $claim = new Claim(['amount' => $amount]);
        $claim->id = 31;
        $claim->setRelation('policy', $policy);

        return $claim;
    }
}
