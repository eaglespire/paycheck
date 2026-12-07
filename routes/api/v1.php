<?php

use App\Http\Controllers\Api\V1\CurrentUserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public API, version 1
|--------------------------------------------------------------------------
|
| Documented endpoints for our own UI, the future mobile app and
| third-party developers. Served under /api/v1 and named "api.v1.*".
|
*/

Route::middleware('auth:sanctum')->group(function () {
    Route::get('user', CurrentUserController::class)->name('user.show');
});
