<?php

use App\Http\Controllers\Web\BusinessController;
use App\Http\Controllers\Web\BusinessOverviewController;
use App\Http\Controllers\Web\DashboardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Auth::routes(['verify' => true]);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('businesses/create', [BusinessController::class, 'create'])->name('businesses.create');

    Route::get('b/{business}', BusinessOverviewController::class)
        ->middleware('can:view,business')
        ->name('businesses.overview');
});
