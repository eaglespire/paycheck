<?php

use App\Http\Controllers\Web\ActivityController;
use App\Http\Controllers\Web\BankAccountController;
use App\Http\Controllers\Web\BillingCallbackController;
use App\Http\Controllers\Web\BillingController;
use App\Http\Controllers\Web\BusinessController;
use App\Http\Controllers\Web\BusinessOverviewController;
use App\Http\Controllers\Web\CategoryController;
use App\Http\Controllers\Web\ClientController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\InvitationController;
use App\Http\Controllers\Web\LinkRequestController;
use App\Http\Controllers\Web\MoneyController;
use App\Http\Controllers\Web\StatementController;
use App\Http\Controllers\Web\TeamController;
use App\Http\Controllers\Web\YearEndPackController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Auth::routes(['verify' => true]);

// Open to guests: the page asks them to sign in or sign up, then brings them back.
Route::get('invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
Route::get('link-requests/{token}', [LinkRequestController::class, 'show'])->name('link-requests.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('businesses/create', [BusinessController::class, 'create'])->name('businesses.create');

    // Paystack sends the payer back here after checkout, with the payment's reference.
    Route::get('billing/callback', BillingCallbackController::class)->name('billing.callback');

    Route::middleware('can:view,business')->group(function () {
        Route::get('b/{business}', BusinessOverviewController::class)->name('businesses.overview');
        Route::get('b/{business}/team', TeamController::class)->name('businesses.team');
        Route::get('b/{business}/bank-accounts', BankAccountController::class)->name('businesses.bank-accounts');
        Route::get('b/{business}/activity', ActivityController::class)->name('businesses.activity');
        Route::get('b/{business}/billing', BillingController::class)->name('businesses.billing');
        Route::get('b/{business}/clients', ClientController::class)->name('businesses.clients');
        Route::get('b/{business}/categories', CategoryController::class)->name('businesses.categories');

        Route::middleware('can:manageStatements,business')->scopeBindings()->group(function () {
            Route::get('b/{business}/statements', [StatementController::class, 'index'])->name('businesses.statements');
            Route::get('b/{business}/statements/{upload}', [StatementController::class, 'show'])->name('businesses.statements.show');
            Route::get('b/{business}/money', MoneyController::class)->name('businesses.money');
            Route::get('b/{business}/money/export', YearEndPackController::class)->middleware('throttle:10,1')->name('businesses.money.export');
        });
    });
});
