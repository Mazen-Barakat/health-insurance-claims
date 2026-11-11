<?php

namespace App\Presentation\Http\Controllers\Api;

use App\Application\Contracts\BusinessCalendar;
use App\Application\Services\DashboardService;
use App\Presentation\Http\Controllers\Controller;
use App\Presentation\Http\Resources\DashboardStatsResource;
use Illuminate\Http\JsonResponse;

/**
 * Summary information for the operations team.
 */
class DashboardController extends Controller
{
    /**
     * Headline figures: members, claims per status, and recent claims.
     */
    public function stats(DashboardService $dashboard): DashboardStatsResource
    {
        return new DashboardStatsResource($dashboard->stats());
    }

    /**
     * Business settings a client needs to present data consistently:
     * the currency, the business timezone, and today's date in that timezone
     * (the latest treatment date the API will accept).
     */
    public function settings(BusinessCalendar $calendar): JsonResponse
    {
        return new JsonResponse([
            'data' => [
                'currency' => config('claims.currency'),
                'timezone' => config('claims.timezone'),
                'today' => $calendar->today()->toDateString(),
            ],
        ]);
    }
}
