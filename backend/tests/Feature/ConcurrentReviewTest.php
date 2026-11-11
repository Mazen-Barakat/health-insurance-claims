<?php

namespace Tests\Feature;

use App\Domain\Claims\Models\Claim;
use App\Domain\Policies\Models\Policy;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Accurate benefits when claims are reviewed at the same time.
 *
 * These tests start real, separate PHP processes that each open their own
 * MySQL connection and decide claims at the same instant. Unlike the rest of
 * the suite they commit their data (a wrapping test transaction would hide
 * rows from the other processes), so the tables are emptied before and after.
 */
#[Group('concurrency')]
class ConcurrentReviewTest extends TestCase
{
    /**
     * Tables written by these tests, children first.
     *
     * @var list<string>
     */
    private const TABLES = ['claims', 'policies', 'healthcare_providers', 'members'];

    /**
     * Seconds given to the reviewer processes to boot before they all act.
     */
    private const START_DELAY = 2.5;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');
        $this->emptyTables();
    }

    protected function tearDown(): void
    {
        $this->emptyTables();

        parent::tearDown();
    }

    public function test_simultaneous_approvals_never_exceed_the_annual_limit(): void
    {
        // Ten reviewers each approve a different 3,000 claim on a 10,000 policy.
        // Only three approvals (9,000) fit; a fourth would break the limit.
        $policy = Policy::factory()->withLimit('10000.00')->create();
        $claims = Claim::factory()->for($policy)->amount('3000.00')->count(10)->create();

        $results = $this->decideSimultaneously($claims->map(fn (Claim $claim): array => ['approve', $claim->id])->all());

        $this->assertSame(
            ['approved' => 3, 'insufficient_benefit' => 7],
            $this->tally($results),
            'Exactly three of the ten competing approvals may succeed.',
        );
        $this->assertSame('9000.00', $this->approvedTotal($policy));
        $this->assertSame(3, Claim::query()->where('status', 'approved')->count());
        $this->assertSame(7, Claim::query()->where('status', 'pending')->count());
    }

    public function test_simultaneous_approvals_that_fit_exactly_all_succeed(): void
    {
        // Four claims of 2,500 use the 10,000 limit exactly: none may be refused.
        $policy = Policy::factory()->withLimit('10000.00')->create();
        $claims = Claim::factory()->for($policy)->amount('2500.00')->count(4)->create();

        $results = $this->decideSimultaneously($claims->map(fn (Claim $claim): array => ['approve', $claim->id])->all());

        $this->assertSame(['approved' => 4], $this->tally($results));
        $this->assertSame('10000.00', $this->approvedTotal($policy));
    }

    public function test_approving_the_same_claim_simultaneously_reduces_the_benefit_exactly_once(): void
    {
        // Eight reviewers approve the very same claim.
        $policy = Policy::factory()->withLimit('10000.00')->create();
        $claim = Claim::factory()->for($policy)->amount('1000.00')->create();

        $results = $this->decideSimultaneously(array_fill(0, 8, ['approve', $claim->id]));

        $this->assertSame(['approved' => 1, 'claim_already_decided' => 7], $this->tally($results));
        $this->assertSame('1000.00', $this->approvedTotal($policy));
    }

    public function test_a_simultaneous_approval_and_rejection_produce_exactly_one_final_decision(): void
    {
        $policy = Policy::factory()->withLimit('10000.00')->create();
        $claim = Claim::factory()->for($policy)->amount('1000.00')->create();

        $results = $this->decideSimultaneously([
            ['approve', $claim->id], ['reject', $claim->id],
            ['approve', $claim->id], ['reject', $claim->id],
            ['approve', $claim->id], ['reject', $claim->id],
        ]);

        $tally = $this->tally($results);
        $claim->refresh();

        // One process won; the other five were told the claim is already decided.
        $this->assertSame(5, $tally['claim_already_decided'] ?? 0);
        $this->assertSame(1, ($tally['approved'] ?? 0) + ($tally['rejected'] ?? 0));
        $this->assertSame(1, $tally[$claim->status->value]);

        // The stored record is consistent with whichever decision won.
        $this->assertNotNull($claim->reviewed_at);
        $this->assertSame($claim->status->value === 'rejected', $claim->rejection_reason !== null);
        $this->assertSame($claim->status->value === 'approved' ? '1000.00' : '0.00', $this->approvedTotal($policy));
    }

    public function test_policies_are_independent_under_simultaneous_review(): void
    {
        // Two members, each with one claim that uses their whole limit.
        $first = Policy::factory()->withLimit('5000.00')->create();
        $second = Policy::factory()->withLimit('5000.00')->create();
        $firstClaims = Claim::factory()->for($first)->amount('5000.00')->count(3)->create();
        $secondClaims = Claim::factory()->for($second)->amount('5000.00')->count(3)->create();

        $results = $this->decideSimultaneously(
            $firstClaims->concat($secondClaims)->map(fn (Claim $claim): array => ['approve', $claim->id])->all()
        );

        $this->assertSame(['approved' => 2, 'insufficient_benefit' => 4], $this->tally($results));
        $this->assertSame('5000.00', $this->approvedTotal($first));
        $this->assertSame('5000.00', $this->approvedTotal($second));
    }

    public function test_an_approval_waits_while_another_transaction_holds_the_policy_lock(): void
    {
        $policy = Policy::factory()->withLimit('10000.00')->create();
        $competing = Claim::factory()->for($policy)->amount('8000.00')->create();
        $claim = Claim::factory()->for($policy)->amount('8000.00')->create();

        // This connection plays a reviewer who is part-way through approving the
        // competing claim: it holds the policy lock and has not committed yet.
        DB::beginTransaction();
        Policy::query()->lockForUpdate()->findOrFail($policy->id);
        Claim::query()->whereKey($competing->id)->update(['status' => 'approved', 'reviewed_at' => now()]);

        $reviewer = $this->reviewer('approve', $claim->id, microtime(true));
        $reviewer->start();

        // The second reviewer must be blocked for as long as the lock is held.
        usleep(2_000_000);
        $this->assertTrue($reviewer->isRunning(), 'The approval did not wait for the policy lock.');

        DB::commit();
        $reviewer->wait();

        // Once released, it sees the committed 8,000 and correctly refuses.
        $this->assertSame('insufficient_benefit', $this->parse($reviewer)['code']);
        $this->assertSame('8000.00', $this->approvedTotal($policy));
        $this->assertSame('pending', $claim->fresh()->status->value);
    }

    /**
     * Run the given decisions in separate processes that all act at once.
     *
     * @param  list<array{0: string, 1: int}>  $decisions  Pairs of action ("approve" or "reject") and claim id.
     * @return Collection<int, array{outcome: string, code: string|null}>
     */
    private function decideSimultaneously(array $decisions): Collection
    {
        $startAt = microtime(true) + self::START_DELAY;

        $processes = array_map(
            fn (array $decision): Process => $this->reviewer($decision[0], $decision[1], $startAt),
            $decisions,
        );

        foreach ($processes as $process) {
            $process->start();
        }

        return collect($processes)->map(function (Process $process): array {
            $process->wait();

            return $this->parse($process);
        });
    }

    /**
     * A reviewer process for one decision, connected to the test database.
     */
    private function reviewer(string $action, int $claimId, float $startAt): Process
    {
        return new Process(
            [PHP_BINARY, base_path('tests/Support/bin/review_claim.php'), $action, (string) $claimId, (string) $startAt],
            base_path(),
            [
                'APP_ENV' => 'testing',
                'DB_DATABASE' => (string) config('database.connections.mysql.database'),
                'LOG_CHANNEL' => 'null',
            ],
            null,
            60,
        );
    }

    /**
     * Decode a reviewer's outcome, failing the test on anything unexpected.
     *
     * @return array{outcome: string, code: string|null}
     */
    private function parse(Process $process): array
    {
        $result = json_decode(trim($process->getOutput()), true);

        $this->assertIsArray($result, 'Reviewer process produced no result: '.$process->getErrorOutput());
        $this->assertNotSame('error', $result['outcome'], 'Reviewer process failed: '.($result['code'] ?? ''));

        return $result;
    }

    /**
     * Count results by what happened: the new status, or the refusal code.
     *
     * @param  Collection<int, array{outcome: string, code: string|null}>  $results
     * @return array<string, int>
     */
    private function tally(Collection $results): array
    {
        return $results
            ->countBy(fn (array $result): string => $result['code'] ?? $result['outcome'])
            ->sortKeys()
            ->all();
    }

    /**
     * Sum of approved claims on a policy, computed by the database.
     */
    private function approvedTotal(Policy $policy): string
    {
        return (string) DB::table('claims')
            ->where('policy_id', $policy->id)
            ->where('status', 'approved')
            ->selectRaw('CAST(COALESCE(SUM(amount), 0) AS DECIMAL(14,2)) AS total')
            ->value('total');
    }

    /**
     * Remove every row these tests may have committed.
     */
    private function emptyTables(): void
    {
        // A test that failed mid-way may have left a transaction open.
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }

        Schema::disableForeignKeyConstraints();

        foreach (self::TABLES as $table) {
            DB::table($table)->truncate();
        }

        Schema::enableForeignKeyConstraints();
    }
}
