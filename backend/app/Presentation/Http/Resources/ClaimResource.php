<?php

namespace App\Presentation\Http\Resources;

use App\Domain\Claims\Models\Claim;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON representation of a claim with its member, policy and provider.
 *
 * Dates without a time ("treatment_date") are plain calendar days.
 * Timestamps are ISO 8601 in UTC. Amounts are strings with two decimals.
 *
 * @property-read Claim $resource
 */
class ClaimResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $claim = $this->resource;
        $policy = $claim->policy;
        $member = $policy->member;

        return [
            'id' => $claim->id,
            'reference' => $claim->reference,
            'status' => $claim->status->value,
            'status_label' => $claim->status->label(),
            'amount' => $claim->amount,
            'treatment_date' => $claim->treatment_date->toDateString(),
            'rejection_reason' => $claim->rejection_reason,
            'submitted_at' => $claim->created_at?->toIso8601ZuluString(),
            'reviewed_at' => $claim->reviewed_at?->toIso8601ZuluString(),
            'provider' => [
                'id' => $claim->provider->id,
                'name' => $claim->provider->name,
            ],
            'member' => [
                'id' => $member->id,
                'member_number' => $member->member_number,
                'full_name' => $member->full_name,
            ],
            'policy' => [
                'id' => $policy->id,
                'policy_number' => $policy->policy_number,
                'coverage_start' => $policy->coverage_start->toDateString(),
                'coverage_end' => $policy->coverage_end->toDateString(),
                'annual_limit' => $policy->annual_limit,
            ],
        ];
    }
}
