<?php

use App\Presentation\Http\Controllers\Api\ClaimController;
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
    Route::get('/ping', fn () => response()->json(['message' => 'pong']));

    // Coverage
    Route::get('/members', [MemberController::class, 'index']);
    Route::get('/members/{member}', [MemberController::class, 'show'])->whereNumber('member');

    // Reference data
    Route::get('/providers', [HealthcareProviderController::class, 'index']);

    // Claims
    Route::post('/claims', [ClaimController::class, 'store']);
});
