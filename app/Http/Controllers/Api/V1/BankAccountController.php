<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreBankAccountRequest;
use App\Http\Requests\Api\V1\UpdateBankAccountRequest;
use App\Http\Resources\V1\BankAccountResource;
use App\Models\BankAccount;
use App\Models\Business;
use App\Services\BankAccounts\AddBankAccount;
use App\Services\BankAccounts\RemoveBankAccount;
use App\Services\BankAccounts\RenameBankAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * A business's bank accounts. Routes are scoped, so {bankAccount} always
 * belongs to {business}, and removed accounts are not found.
 */
class BankAccountController extends Controller
{
    /**
     * List the bank accounts in the order they were added. Any member can see them.
     */
    public function index(Business $business): AnonymousResourceCollection
    {
        return BankAccountResource::collection($business->bankAccounts()->with('bank')->orderBy('id')->get());
    }

    /**
     * Add a bank account, or restore it if it was removed before.
     */
    public function store(StoreBankAccountRequest $request, Business $business, AddBankAccount $addBankAccount): JsonResponse
    {
        $bankAccount = $addBankAccount->handle(
            $business,
            $request->bank(),
            $request->string('account_number')->value(),
            $request->string('account_name')->value(),
        );

        return (new BankAccountResource($bankAccount->load('bank')))
            ->response()
            ->setStatusCode($bankAccount->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Rename a bank account.
     */
    public function update(UpdateBankAccountRequest $request, Business $business, BankAccount $bankAccount, RenameBankAccount $renameBankAccount): BankAccountResource
    {
        return new BankAccountResource(
            $renameBankAccount->handle($bankAccount, $request->string('account_name')->value())->load('bank')
        );
    }

    /**
     * Remove a bank account. Its transactions are kept.
     */
    public function destroy(Business $business, BankAccount $bankAccount, RemoveBankAccount $removeBankAccount): Response
    {
        Gate::authorize('manageBankAccounts', $business);

        $removeBankAccount->handle($bankAccount);

        return response()->noContent();
    }
}
