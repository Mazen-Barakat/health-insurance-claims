<?php

namespace Tests\Feature\Infrastructure;

use App\Application\Contracts\TransactionManager;
use App\Domain\Members\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * Units of work are atomic: all of their changes are kept, or none are.
 */
class DatabaseTransactionManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_keeps_the_changes_and_returns_the_result_when_the_work_succeeds(): void
    {
        $result = $this->app->make(TransactionManager::class)->run(function (): string {
            Member::factory()->create(['member_number' => 'MBR-900001']);

            return 'done';
        });

        $this->assertSame('done', $result);
        $this->assertDatabaseHas('members', ['member_number' => 'MBR-900001']);
    }

    public function test_it_discards_every_change_when_the_work_fails(): void
    {
        try {
            $this->app->make(TransactionManager::class)->run(function (): void {
                Member::factory()->create(['member_number' => 'MBR-900001']);
                Member::factory()->create(['member_number' => 'MBR-900002']);

                throw new RuntimeException('Something went wrong half-way.');
            });
            $this->fail('The exception was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Something went wrong half-way.', $exception->getMessage());
        }

        $this->assertDatabaseMissing('members', ['member_number' => 'MBR-900001']);
        $this->assertDatabaseMissing('members', ['member_number' => 'MBR-900002']);
    }
}
