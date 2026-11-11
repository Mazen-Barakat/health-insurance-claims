<?php

use App\Presentation\Http\Controllers\Api\ClaimController;
use App\Presentation\Http\Controllers\Api\ClaimReviewController;
use App\Presentation\Http\Controllers\Api\DashboardController;
use App\Presentation\Http\Controllers\Api\HealthcareProviderController;
use App\Presentation\Http\Controllers\Api\MemberController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| All routes are served under the "/api" prefix and are versioned so the
| contract can evolve without breaking existing clients.
|
*/

Route::prefix('v1')->group(function (): void {
    // Everything that only reads data.
    Route::middleware('throttle:api-reads')->group(function (): void {
        // Overview
        Route::get('/settings', [DashboardController::class, 'settings']);
        Route::get('/dashboard/stats', [DashboardController::class, 'stats']);

        // Coverage
        Route::get('/members', [MemberController::class, 'index']);
        Route::get('/members/{member}', [MemberController::class, 'show'])->whereNumber('member');

        // Reference data
        Route::get('/providers', [HealthcareProviderController::class, 'index']);

        // Claims
        Route::get('/claims', [ClaimController::class, 'index']);
        Route::get('/claims/export', [ClaimController::class, 'export']);
        Route::get('/claims/possible-duplicates', [ClaimController::class, 'possibleDuplicates']);
        Route::get('/claims/{claim}', [ClaimController::class, 'show'])->whereNumber('claim');
    });

    // Everything that changes data, with a stricter limit.
    Route::middleware('throttle:api-writes')->group(function (): void {
        Route::post('/claims', [ClaimController::class, 'store']);

        // Review decisions (final)
        Route::post('/claims/{claim}/approve', [ClaimReviewController::class, 'approve'])->whereNumber('claim');
        Route::post('/claims/{claim}/reject', [ClaimReviewController::class, 'reject'])->whereNumber('claim');
    });
});
