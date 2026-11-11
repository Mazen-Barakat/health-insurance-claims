<?php

namespace Tests\Feature;

use App\Domain\Members\Models\Member;
use App\Domain\Policies\Models\Policy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Requests are limited per client: a stricter limit for changes, a generous
 * one for reads. Over the limit the API answers 429 in the usual error shape.
 */
class RateLimitingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-15 09:00:00');
        config(['claims.rate_limits.reads' => 3, 'claims.rate_limits.writes' => 2]);
    }

    public function test_writes_over_the_limit_are_refused_with_a_retry_hint(): void
    {
        $payload = $this->claimPayload();

        $this->postJson('/api/v1/claims', $payload)->assertCreated();
        $this->postJson('/api/v1/claims', $payload)->assertCreated();

        $this->postJson('/api/v1/claims', $payload)
            ->assertStatus(429)
            ->assertExactJson([
                'message' => 'Too many requests. Please wait a moment and try again.',
                'code' => 'too_many_requests',
            ])
            ->assertHeader('Retry-After');

        $this->assertDatabaseCount('claims', 2);
    }

    public function test_reads_have_their_own_limit(): void
    {
        $this->postJson('/api/v1/claims', $this->claimPayload())->assertCreated();
        $this->postJson('/api/v1/claims', $this->claimPayload())->assertCreated();

        // The write limit is used up, but reading still works.
        foreach (range(1, 3) as $attempt) {
            $this->getJson('/api/v1/claims')->assertOk();
        }

        $this->getJson('/api/v1/claims')->assertStatus(429)->assertJsonPath('code', 'too_many_requests');
    }

    public function test_each_client_address_is_counted_separately(): void
    {
        foreach (range(1, 3) as $attempt) {
            $this->getJson('/api/v1/members')->assertOk();
        }
        $this->getJson('/api/v1/members')->assertStatus(429);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->getJson('/api/v1/members')
            ->assertOk();
    }

    public function test_the_limit_follows_the_forwarded_client_address_from_a_trusted_proxy(): void
    {
        $fromProxy = fn (string $client) => $this->withServerVariables([
            'REMOTE_ADDR' => '172.18.0.5',
            'HTTP_X_FORWARDED_FOR' => $client,
        ]);

        foreach (range(1, 3) as $attempt) {
            $fromProxy('198.51.100.1')->getJson('/api/v1/members')->assertOk();
        }
        $fromProxy('198.51.100.1')->getJson('/api/v1/members')->assertStatus(429);

        // Another client behind the same proxy is not affected.
        $fromProxy('198.51.100.2')->getJson('/api/v1/members')->assertOk();
    }

    /**
     * A valid claim submission.
     *
     * @return array<string, mixed>
     */
    private function claimPayload(): array
    {
        $policy = Policy::query()->first() ?? Policy::factory()->for(Member::factory())->create();

        return [
            'member_id' => $policy->member_id,
            'provider_name' => 'Cairo Medical Center',
            'treatment_date' => '2026-06-01',
            'amount' => '100.00',
        ];
    }
}
