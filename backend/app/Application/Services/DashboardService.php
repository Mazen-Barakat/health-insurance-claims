<?php

namespace App\Application\Services;

use App\Application\Contracts\BusinessCalendar;
use App\Application\DTOs\DashboardStats;
use App\Domain\Claims\Contracts\ClaimRepository;
use App\Domain\Members\Contracts\MemberRepository;

/**
 * Gathers the summary figures shown on the operations dashboard.
 */
final class DashboardService
{
    /**
     * Number of recent claims shown on the dashboard.
     */
    private const RECENT_CLAIMS = 5;

    /**
     * @param  MemberRepository  $members  Counts members and active coverage.
     * @param  ClaimRepository  $claims  Supplies claim statistics and recent claims.
     * @param  BusinessCalendar  $calendar  Supplies today's date in the business timezone.
     */
    public function __construct(
        private readonly MemberRepository $members,
        private readonly ClaimRepository $claims,
        private readonly BusinessCalendar $calendar,
    ) {}

    /**
     * The current dashboard figures.
     */
    public function stats(): DashboardStats
    {
        return new DashboardStats(
            memberCount: $this->members->count(),
            activeCoverageCount: $this->members->countCoveredOn($this->calendar->today()),
            claims: $this->claims->statistics(),
            recentClaims: $this->claims->latest(self::RECENT_CLAIMS),
        );
    }
}
