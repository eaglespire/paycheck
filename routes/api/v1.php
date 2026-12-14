<?php

use App\Http\Controllers\Api\V1\AcceptInvitationController;
use App\Http\Controllers\Api\V1\ActivityController;
use App\Http\Controllers\Api\V1\BankAccountController;
use App\Http\Controllers\Api\V1\BankController;
use App\Http\Controllers\Api\V1\BusinessController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CategoryRuleController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\CurrentUserController;
use App\Http\Controllers\Api\V1\InvitationController;
use App\Http\Controllers\Api\V1\LinkRequestController;
use App\Http\Controllers\Api\V1\LinkRequestResponseController;
use App\Http\Controllers\Api\V1\MemberController;
use App\Http\Controllers\Api\V1\MoneyController;
use App\Http\Controllers\Api\V1\PlanController;
use App\Http\Controllers\Api\V1\PracticeController;
use App\Http\Controllers\Api\V1\StatementController;
use App\Http\Controllers\Api\V1\StatementSuggestionController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\TransactionController;
use App\Http\Controllers\Api\V1\TransferController;
use App\Http\Controllers\Api\V1\YearEndPackController;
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

    // Open to unverified users: accepting an emailed invitation verifies the address.
    Route::post('invitations/accept', AcceptInvitationController::class)
        ->middleware('throttle:invitations')
        ->name('invitations.accept');

    // An owner answering an accounting firm's emailed request. Accepting verifies the address.
    Route::post('link-requests/accept', [LinkRequestResponseController::class, 'accept'])
        ->middleware('throttle:invitations')
        ->name('link-requests.accept');
    Route::post('link-requests/decline', [LinkRequestResponseController::class, 'decline'])
        ->middleware('throttle:invitations')
        ->name('link-requests.decline');

    Route::middleware('verified')->group(function () {
        Route::get('banks', BankController::class)->name('banks.index');
        Route::get('plans', PlanController::class)->name('plans.index');

        Route::apiResource('businesses', BusinessController::class)->only(['index', 'store', 'show']);

        Route::prefix('businesses/{business}')
            ->name('businesses.')
            ->middleware('can:view,business')
            ->scopeBindings()
            ->group(function () {
                Route::get('members', [MemberController::class, 'index'])->name('members.index');
                Route::patch('members/{user:ulid}', [MemberController::class, 'update'])->name('members.update');
                Route::delete('members/{user:ulid}', [MemberController::class, 'destroy'])
                    ->middleware('throttle:6,1')
                    ->name('members.destroy');

                Route::get('invitations', [InvitationController::class, 'index'])->name('invitations.index');
                Route::post('invitations', [InvitationController::class, 'store'])
                    ->middleware('throttle:invitations')
                    ->name('invitations.store');
                Route::post('invitations/{invitation}/resend', [InvitationController::class, 'resend'])
                    ->middleware('throttle:invitations')
                    ->name('invitations.resend');
                Route::delete('invitations/{invitation}', [InvitationController::class, 'destroy'])->name('invitations.destroy');

                Route::get('activity', ActivityController::class)->name('activity.index');

                Route::get('clients/requests', [LinkRequestController::class, 'index'])->name('link-requests.index');
                Route::post('clients/requests', [LinkRequestController::class, 'store'])
                    ->middleware('throttle:invitations')
                    ->name('link-requests.store');
                Route::post('clients/requests/{linkRequest}/resend', [LinkRequestController::class, 'resend'])
                    ->middleware('throttle:invitations')
                    ->name('link-requests.resend');
                Route::delete('clients/requests/{linkRequest}', [LinkRequestController::class, 'destroy'])->name('link-requests.destroy');

                Route::get('clients', [ClientController::class, 'index'])->name('clients.index');
                Route::post('clients', [ClientController::class, 'store'])->name('clients.store');
                Route::delete('clients/{client}', [ClientController::class, 'destroy'])
                    ->middleware('throttle:6,1')
                    ->name('clients.destroy');
                Route::delete('practice', [PracticeController::class, 'destroy'])
                    ->middleware('throttle:6,1')
                    ->name('practice.destroy');

                Route::prefix('subscription')
                    ->name('subscription.')
                    ->controller(SubscriptionController::class)
                    ->group(function () {
                        Route::get('/', 'show')->middleware('can:manageBilling,business')->name('show');
                        Route::get('payments', 'payments')->middleware('can:manageBilling,business')->name('payments');
                        Route::post('checkout', 'checkout')->middleware('throttle:billing')->name('checkout');
                        Route::post('plan', 'changePlan')->middleware('throttle:billing')->name('change-plan');
                        Route::post('cancel', 'cancel')->middleware('throttle:6,1')->name('cancel');
                        Route::post('resume', 'resume')->middleware('throttle:billing')->name('resume');
                        Route::post('card-link', 'cardLink')->middleware('throttle:billing')->name('card-link');
                    });

                Route::get('money', MoneyController::class)->name('money');
                Route::get('money/export', YearEndPackController::class)->middleware('throttle:10,1')->name('money.export');

                Route::get('statements', [StatementController::class, 'index'])->name('statements.index');
                Route::post('statements', [StatementController::class, 'store'])
                    ->middleware(['subscribed', 'throttle:10,1'])
                    ->name('statements.store');
                Route::get('statements/{upload}', [StatementController::class, 'show'])->name('statements.show');
                Route::get('statements/{upload}/transactions', [StatementController::class, 'transactions'])->name('statements.transactions');
                Route::delete('statements/{upload}', [StatementController::class, 'destroy'])->name('statements.destroy');
                Route::post('statements/{upload}/transactions', [TransactionController::class, 'store'])
                    ->middleware('subscribed')
                    ->name('statements.transactions.store');
                Route::post('statements/{upload}/suggestions', [StatementSuggestionController::class, 'store'])
                    ->middleware(['subscribed', 'throttle:category-suggestions'])
                    ->name('statements.suggestions.store');
                Route::post('statements/{upload}/suggestions/accept', [StatementSuggestionController::class, 'accept'])
                    ->middleware('subscribed')
                    ->name('statements.suggestions.accept');

                Route::middleware('subscribed')->group(function () {
                    Route::post('transactions/category', [TransactionController::class, 'categorise'])->name('transactions.categorise');
                    Route::patch('transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
                    Route::delete('transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
                    Route::put('transactions/{transaction}/category', [TransactionController::class, 'category'])->name('transactions.category');
                    Route::post('transactions/{transaction}/transfer', [TransferController::class, 'store'])->name('transactions.transfer.store');
                    Route::delete('transactions/{transaction}/transfer', [TransferController::class, 'destroy'])->name('transactions.transfer.destroy');
                });

                Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
                Route::get('category-rules', [CategoryRuleController::class, 'index'])->name('category-rules.index');
                Route::middleware('subscribed')->group(function () {
                    Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
                    Route::patch('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
                    Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
                    Route::post('category-rules', [CategoryRuleController::class, 'store'])->name('category-rules.store');
                    Route::delete('category-rules/{categoryRule}', [CategoryRuleController::class, 'destroy'])->name('category-rules.destroy');
                });

                Route::post('bank-accounts/lookup', [BankAccountController::class, 'lookup'])
                    ->middleware('throttle:bank-account-name-checks')
                    ->name('bank-accounts.lookup');
                Route::apiResource('bank-accounts', BankAccountController::class)
                    ->only(['index', 'store', 'update', 'destroy'])
                    ->parameters(['bank-accounts' => 'bankAccount'])
                    ->middlewareFor('store', 'throttle:bank-account-name-checks');
            });
    });
});
