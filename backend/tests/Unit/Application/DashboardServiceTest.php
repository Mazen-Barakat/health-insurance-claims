<?php

namespace Tests\Unit\Application;

use App\Application\Services\DashboardService;
use App\Domain\Claims\Contracts\ClaimRepository;
use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\ValueObjects\ClaimStatistics;
use App\Domain\Members\Contracts\MemberRepository;
use App\Domain\Shared\ValueObjects\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Mockery;
use Tests\Support\FixedCalendar;
use Tests\TestCase;

/**
 * Dashboard figures, with repositories replaced by doubles.
 */
class DashboardServiceTest extends TestCase
{
    public function test_it_gathers_member_counts_claim_statistics_and_recent_claims(): void
    {
        $statistics = new ClaimStatistics(
            ['pending' => 2, 'approved' => 3],
            ['pending' => Money::of('500'), 'approved' => Money::of('9000.50')],
        );
        $recent = new Collection;

        $members = Mockery::mock(MemberRepository::class);
        $members->shouldReceive('count')->once()->andReturn(7);
        $members->shouldReceive('countCoveredOn')->once()
            ->with(Mockery::on(fn (CarbonInterface $date) => $date->toDateString() === '2026-06-15'))
            ->andReturn(6);

        $claims = Mockery::mock(ClaimRepository::class);
        $claims->shouldReceive('statistics')->once()->andReturn($statistics);
        $claims->shouldReceive('latest')->once()->with(5)->andReturn($recent);

        $stats = (new DashboardService($members, $claims, new FixedCalendar('2026-06-15 10:00:00')))->stats();

        $this->assertSame(7, $stats->memberCount);
        $this->assertSame(6, $stats->activeCoverageCount);
        $this->assertSame($recent, $stats->recentClaims);
        $this->assertSame(5, $stats->claims->totalCount());
        $this->assertSame(3, $stats->claims->count(ClaimStatus::Approved));
        $this->assertSame('9000.50', $stats->claims->total(ClaimStatus::Approved)->toString());
        // A status without any claim reports zero rather than being absent.
        $this->assertSame(0, $stats->claims->count(ClaimStatus::Rejected));
        $this->assertSame('0.00', $stats->claims->total(ClaimStatus::Rejected)->toString());
    }
}
