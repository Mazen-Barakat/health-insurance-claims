<?php

namespace App\Application\DTOs;

use App\Domain\Claims\Models\Claim;
use App\Domain\Claims\ValueObjects\ClaimStatistics;
use Illuminate\Database\Eloquent\Collection;

/**
 * Headline figures for the operations dashboard.
 */
final readonly class DashboardStats
{
    /**
     * @param  int  $memberCount  Number of members.
     * @param  int  $activeCoverageCount  Members with a policy covering today.
     * @param  ClaimStatistics  $claims  Claim counts and totals per status.
     * @param  Collection<int, Claim>  $recentClaims  The most recently submitted claims.
     */
    public function __construct(
        public int $memberCount,
        public int $activeCoverageCount,
        public ClaimStatistics $claims,
        public Collection $recentClaims,
    ) {}
}
