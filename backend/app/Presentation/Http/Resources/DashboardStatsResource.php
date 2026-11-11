<?php

namespace App\Presentation\Http\Resources;

use App\Application\DTOs\DashboardStats;
use App\Domain\Claims\Enums\ClaimStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON representation of the dashboard figures.
 *
 * @property-read DashboardStats $resource
 */
class DashboardStatsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $claims = $this->resource->claims;

        $byStatus = [];
        foreach (ClaimStatus::cases() as $status) {
            $byStatus[$status->value] = [
                'count' => $claims->count($status),
                'amount' => $claims->total($status)->toString(),
            ];
        }

        return [
            'members' => [
                'total' => $this->resource->memberCount,
                'with_active_coverage' => $this->resource->activeCoverageCount,
            ],
            'claims' => ['total' => $claims->totalCount()] + $byStatus,
            'recent_claims' => ClaimResource::collection($this->resource->recentClaims),
        ];
    }
}
