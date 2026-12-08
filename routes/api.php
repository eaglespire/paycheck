<?php

use App\Http\Controllers\Webhooks\PaystackWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('api.v1.')
    ->group(base_path('routes/api/v1.php'));

Route::prefix('internal')
    ->name('api.internal.')
    ->middleware('auth:sanctum')
    ->group(base_path('routes/api/internal.php'));

// Signed by Paystack, not by a user: the controller checks the signature.
Route::post('webhooks/paystack', PaystackWebhookController::class)->name('webhooks.paystack');
