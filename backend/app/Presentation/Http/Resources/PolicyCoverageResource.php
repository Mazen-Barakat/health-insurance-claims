<?php

namespace App\Presentation\Http\Resources;

use App\Application\DTOs\PolicyCoverage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON representation of a policy with its benefit position.
 * Monetary values are strings with two decimals, never floats.
 *
 * @property-read PolicyCoverage $resource
 */
class PolicyCoverageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $policy = $this->resource->policy;
        $benefit = $this->resource->benefit;

        return [
            'id' => $policy->id,
            'policy_number' => $policy->policy_number,
            'coverage_start' => $policy->coverage_start->toDateString(),
            'coverage_end' => $policy->coverage_end->toDateString(),
            'state' => $this->resource->state->value,
            'annual_limit' => $benefit->annualLimit->toString(),
            'approved_total' => $benefit->approvedTotal->toString(),
            'pending_total' => $benefit->pendingTotal->toString(),
            'remaining_benefit' => $benefit->remaining()->toString(),
            'used_percentage' => $benefit->usedPercentage(),
        ];
    }
}
