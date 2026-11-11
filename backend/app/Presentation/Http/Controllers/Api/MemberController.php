<?php

namespace App\Presentation\Http\Controllers\Api;

use App\Application\Services\CoverageService;
use App\Presentation\Http\Controllers\Controller;
use App\Presentation\Http\Requests\ListMembersRequest;
use App\Presentation\Http\Resources\MemberCoverageResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Member coverage: who is insured, for which dates, and how much benefit remains.
 */
class MemberController extends Controller
{
    /**
     * @param  CoverageService  $coverage  Provides members with their coverage details.
     */
    public function __construct(private readonly CoverageService $coverage) {}

    /**
     * List all members with their coverage and remaining benefit.
     */
    public function index(ListMembersRequest $request): AnonymousResourceCollection
    {
        return MemberCoverageResource::collection(
            $this->coverage->listMembers($request->search())
        );
    }

    /**
     * Show one member's coverage and remaining benefit.
     */
    public function show(int $member): MemberCoverageResource
    {
        return new MemberCoverageResource($this->coverage->getMember($member));
    }
}
