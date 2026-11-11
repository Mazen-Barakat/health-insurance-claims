<?php

namespace App\Presentation\Http\Controllers\Api;

use App\Application\Actions\SubmitClaim;
use App\Presentation\Http\Controllers\Controller;
use App\Presentation\Http\Requests\SubmitClaimRequest;
use App\Presentation\Http\Resources\ClaimResource;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reimbursement claims: submission, search and detail.
 */
class ClaimController extends Controller
{
    /**
     * Submit a new claim. It always starts as Pending.
     */
    public function store(SubmitClaimRequest $request, SubmitClaim $submitClaim): JsonResponse
    {
        $claim = $submitClaim->execute($request->toData());

        return (new ClaimResource($claim))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
