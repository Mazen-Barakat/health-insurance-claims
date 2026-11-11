<?php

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
});
