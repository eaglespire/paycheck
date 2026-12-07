<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('api.v1.')
    ->group(base_path('routes/api/v1.php'));

Route::prefix('internal')
    ->name('api.internal.')
    ->middleware('auth:sanctum')
    ->group(base_path('routes/api/internal.php'));
