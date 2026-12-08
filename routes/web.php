<?php

use App\Http\Controllers\Web\ActivityController;
use App\Http\Controllers\Web\BankAccountController;
use App\Http\Controllers\Web\BusinessController;
use App\Http\Controllers\Web\BusinessOverviewController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\InvitationController;
use App\Http\Controllers\Web\TeamController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Auth::routes(['verify' => true]);

// Open to guests: the page asks them to sign in or sign up, then brings them back.
Route::get('invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('businesses/create', [BusinessController::class, 'create'])->name('businesses.create');

    Route::middleware('can:view,business')->group(function () {
        Route::get('b/{business}', BusinessOverviewController::class)->name('businesses.overview');
        Route::get('b/{business}/team', TeamController::class)->name('businesses.team');
        Route::get('b/{business}/bank-accounts', BankAccountController::class)->name('businesses.bank-accounts');
        Route::get('b/{business}/activity', ActivityController::class)->name('businesses.activity');
    });
});
