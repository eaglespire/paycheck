<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ConfirmTransferRequest;
use App\Http\Resources\V1\TransactionResource;
use App\Models\Business;
use App\Models\Transaction;
use App\Services\Transfers\PairTransfer;
use App\Services\Transfers\UnpairTransfers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Money moved between a business's own accounts: confirming a pair the
 * matching wasn't sure of, or saying a pair isn't one. Both halves are
 * filed under "Between own accounts", or taken out of it, together.
 */
class TransferController extends Controller
{
    /**
     * Pair the row with the other half (transaction: its id).
     */
    public function store(ConfirmTransferRequest $request, Business $business, Transaction $transaction, PairTransfer $pairTransfer): TransactionResource
    {
        $pairTransfer->handle($business, $transaction, $request->otherTransaction() ?? abort(422), $request->user());

        return new TransactionResource($transaction->refresh()->load(['category', 'matchedTransaction']));
    }

    /**
     * Say the row and its other half aren't a transfer between own accounts.
     */
    public function destroy(Request $request, Business $business, Transaction $transaction, UnpairTransfers $unpairTransfers): TransactionResource
    {
        Gate::authorize('manageStatements', $business);

        abort_if($transaction->matched_transaction_id === null, 409, __('This row isn’t paired with another.'));

        $unpairTransfers->handle([$transaction], $request->user());

        return new TransactionResource($transaction->refresh()->load('category'));
    }
}
