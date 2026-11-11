<?php

namespace App\Presentation\Http\Controllers\Api;

use App\Application\Actions\ApproveClaim;
use App\Application\Actions\RejectClaim;
use App\Application\Services\ClaimReviewService;
use App\Presentation\Http\Controllers\Controller;
use App\Presentation\Http\Requests\RejectClaimRequest;
use App\Presentation\Http\Resources\ClaimReviewResource;

/**
 * Review decisions on pending claims. Decisions are final.
 */
class ClaimReviewController extends Controller
{
    /**
     * @param  ClaimReviewService  $reviews  Builds the reviewer's view of a claim.
     */
    public function __construct(private readonly ClaimReviewService $reviews) {}

    /**
     * Approve a pending claim, provided the remaining benefit covers it.
     */
    public function approve(int $claim, ApproveClaim $approveClaim): ClaimReviewResource
    {
        return new ClaimReviewResource(
            $this->reviews->describe($approveClaim->execute($claim))
        );
    }

    /**
     * Reject a pending claim with a reason.
     */
    public function reject(int $claim, RejectClaimRequest $request, RejectClaim $rejectClaim): ClaimReviewResource
    {
        return new ClaimReviewResource(
            $this->reviews->describe($rejectClaim->execute($claim, $request->reason()))
        );
    }
}
