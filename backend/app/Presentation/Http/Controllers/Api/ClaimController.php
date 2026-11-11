<?php

namespace App\Presentation\Http\Controllers\Api;

use App\Application\Actions\SubmitClaim;
use App\Application\Contracts\BusinessCalendar;
use App\Application\Services\ClaimReviewService;
use App\Application\Services\ClaimSearchService;
use App\Application\Services\DuplicateClaimFinder;
use App\Presentation\Http\Controllers\Controller;
use App\Presentation\Http\Requests\CheckDuplicateClaimRequest;
use App\Presentation\Http\Requests\ListClaimsRequest;
use App\Presentation\Http\Requests\SubmitClaimRequest;
use App\Presentation\Http\Resources\ClaimResource;
use App\Presentation\Http\Resources\ClaimReviewResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reimbursement claims: submission, search and detail.
 */
class ClaimController extends Controller
{
    /**
     * Find claims: search by member number, filter by status, sort and paginate.
     */
    public function index(ListClaimsRequest $request, ClaimSearchService $search): AnonymousResourceCollection
    {
        return ClaimResource::collection(
            $search->search($request->filters(), $request->pageNumber(), $request->perPage())
        );
    }

    /**
     * Download every claim matching the same filters as a CSV file.
     */
    public function export(ListClaimsRequest $request, ClaimSearchService $search, BusinessCalendar $calendar): StreamedResponse
    {
        $filters = $request->filters();
        $filename = sprintf('claims-%s.csv', $calendar->now()->format('Ymd-His'));

        return response()->streamDownload(function () use ($search, $filters): void {
            $output = fopen('php://output', 'w');

            // Byte order mark so spreadsheet applications read the file as UTF-8.
            fwrite($output, "\xEF\xBB\xBF");

            foreach ($search->exportRows($filters) as $row) {
                fputcsv($output, $row, ',', '"', '');
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Existing claims that look like the one about to be submitted (same
     * member, provider, treatment date and amount). Informational only:
     * submitting is still allowed.
     */
    public function possibleDuplicates(CheckDuplicateClaimRequest $request, DuplicateClaimFinder $duplicates): AnonymousResourceCollection
    {
        return ClaimResource::collection($duplicates->forSubmission($request->toData()));
    }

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

    /**
     * Show one claim with the decisions currently available to a reviewer.
     */
    public function show(int $claim, ClaimReviewService $reviews): ClaimReviewResource
    {
        return new ClaimReviewResource($reviews->get($claim));
    }
}
