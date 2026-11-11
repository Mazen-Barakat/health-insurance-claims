<?php

namespace App\Presentation\Http\Resources;

use App\Application\DTOs\ClaimReview;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON representation of a claim for a reviewer: the claim plus a "review"
 * block stating which decisions are available, why approval is unavailable
 * (in words and as a stable code), and any possible duplicate claims.
 *
 * @property-read ClaimReview $resource
 */
class ClaimReviewResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $review = $this->resource;
        $benefit = $review->benefit;
        $obstacle = $review->approvalObstacle;

        return (new ClaimResource($review->claim))->toArray($request) + [
            'review' => [
                'can_approve' => $review->canApprove(),
                'can_reject' => $review->canReject(),
                'approval_blocked_code' => $obstacle?->errorCode(),
                'approval_blocked_reason' => $obstacle?->getMessage(),
                'annual_limit' => $benefit->annualLimit->toString(),
                'approved_total' => $benefit->approvedTotal->toString(),
                'remaining_benefit' => $benefit->remaining()->toString(),
                'used_percentage' => $benefit->usedPercentage(),
                'possible_duplicates' => $review->possibleDuplicates->map(fn ($duplicate): array => [
                    'id' => $duplicate->id,
                    'reference' => $duplicate->reference,
                    'status' => $duplicate->status->value,
                    'submitted_at' => $duplicate->created_at?->toIso8601ZuluString(),
                ])->values()->all(),
            ],
        ];
    }
}
