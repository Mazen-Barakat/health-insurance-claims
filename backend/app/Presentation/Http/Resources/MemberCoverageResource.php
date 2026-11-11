<?php

namespace App\Presentation\Http\Resources;

use App\Application\DTOs\MemberCoverage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON representation of a member and their coverage.
 *
 * "current_policy" is the policy covering today, or null when the member has
 * no active coverage. "policies" lists every policy, newest first.
 *
 * @property-read MemberCoverage $resource
 */
class MemberCoverageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $member = $this->resource->member;

        return [
            'id' => $member->id,
            'member_number' => $member->member_number,
            'full_name' => $member->full_name,
            'date_of_birth' => $member->date_of_birth->toDateString(),
            'email' => $member->email,
            'current_policy' => $this->resource->current === null
                ? null
                : new PolicyCoverageResource($this->resource->current),
            'policies' => PolicyCoverageResource::collection($this->resource->policies),
        ];
    }
}
