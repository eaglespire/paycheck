<?php

use App\Http\Controllers\Api\V1\AcceptInvitationController;
use App\Http\Controllers\Api\V1\ActivityController;
use App\Http\Controllers\Api\V1\BankAccountController;
use App\Http\Controllers\Api\V1\BankController;
use App\Http\Controllers\Api\V1\BusinessController;
use App\Http\Controllers\Api\V1\CurrentUserController;
use App\Http\Controllers\Api\V1\InvitationController;
use App\Http\Controllers\Api\V1\MemberController;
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

    Route::middleware('verified')->group(function () {
        Route::get('banks', BankController::class)->name('banks.index');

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
