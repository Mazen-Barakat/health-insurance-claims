<?php

namespace Tests\Feature;

use App\Domain\Claims\Models\Claim;
use App\Domain\Policies\Models\Policy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;
use Tests\TestCase;

/**
 * Every decision made through the API leaves exactly one log entry.
 */
class DecisionLoggingTest extends TestCase
{
    use RefreshDatabase;

    private Policy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-15 09:00:00');

        // Send decisions to an in-memory handler for this test.
        config([
            'logging.channels.decisions_test' => ['driver' => 'monolog', 'handler' => TestHandler::class],
            'claims.decision_log_channel' => 'decisions_test',
        ]);

        $this->policy = Policy::factory()->withLimit('10000.00')->create();
    }

    public function test_an_approval_is_logged_once_with_the_benefit_before_and_after(): void
    {
        Claim::factory()->for($this->policy)->amount('6000.00')->approved()->create();
        $claim = Claim::factory()->for($this->policy)->amount('1500.00')->create();

        $this->postJson("/api/v1/claims/{$claim->id}/approve")->assertOk();

        $records = $this->records();
        $this->assertCount(1, $records);
        $this->assertSame('claim.approved', $records[0]->message);
        $this->assertSame($claim->id, $records[0]->context['claim_id']);
        $this->assertSame('4000.00', $records[0]->context['remaining_before']);
        $this->assertSame('2500.00', $records[0]->context['remaining_after']);
    }

    public function test_a_rejection_is_logged_with_its_reason(): void
    {
        $claim = Claim::factory()->for($this->policy)->create();

        $this->postJson("/api/v1/claims/{$claim->id}/reject", ['reason' => 'Not covered by the policy.'])->assertOk();

        $records = $this->records();
        $this->assertCount(1, $records);
        $this->assertSame('claim.rejected', $records[0]->message);
        $this->assertSame('Not covered by the policy.', $records[0]->context['reason']);
    }

    public function test_refused_decisions_are_logged_as_warnings(): void
    {
        $tooLarge = Claim::factory()->for($this->policy)->amount('10000.01')->create();
        $decided = Claim::factory()->for($this->policy)->rejected()->create();

        $this->postJson("/api/v1/claims/{$tooLarge->id}/approve")->assertUnprocessable();
        $this->postJson("/api/v1/claims/{$decided->id}/reject", ['reason' => 'A second opinion.'])->assertConflict();

        $records = $this->records();
        $this->assertSame(
            ['claim.decision_refused', 'claim.decision_refused'],
            array_map(fn (LogRecord $record): string => $record->message, $records),
        );
        $this->assertSame('insufficient_benefit', $records[0]->context['code']);
        $this->assertSame('claim_already_decided', $records[1]->context['code']);
    }

    public function test_invalid_requests_and_unknown_claims_are_not_logged(): void
    {
        $claim = Claim::factory()->for($this->policy)->create();

        $this->postJson("/api/v1/claims/{$claim->id}/reject", ['reason' => ''])->assertUnprocessable();
        $this->postJson('/api/v1/claims/999999/approve')->assertNotFound();

        $this->assertSame([], $this->records());
    }

    /**
     * Log records written to the test decisions channel.
     *
     * @return list<LogRecord>
     */
    private function records(): array
    {
        /** @var TestHandler $handler */
        $handler = Log::channel('decisions_test')->getLogger()->getHandlers()[0];

        return $handler->getRecords();
    }
}
