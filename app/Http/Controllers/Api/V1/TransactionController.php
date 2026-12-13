<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CategoriseTransactionsRequest;
use App\Http\Requests\Api\V1\StoreStatementRowRequest;
use App\Http\Requests\Api\V1\UpdateTransactionCategoryRequest;
use App\Http\Requests\Api\V1\UpdateTransactionRequest;
use App\Http\Resources\V1\TransactionResource;
use App\Models\Business;
use App\Models\Transaction;
use App\Models\Upload;
use App\Services\Categories\DescriptionMatcher;
use App\Services\Categories\RememberCategoryRule;
use App\Services\Categories\SetCategory;
use App\Services\Statements\AddStatementRow;
use App\Services\Statements\CorrectTransaction;
use App\Services\Statements\DeleteStatementRow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Correcting and categorising a business's rows. Routes are scoped, so
 * {transaction} and {upload} always belong to {business}.
 *
 * Changing a statement's rows runs its balance check again, so the
 * statement's status can change from "needs_review" to "completed".
 */
class TransactionController extends Controller
{
    /**
     * Add a row the AI missed to a statement.
     */
    public function store(StoreStatementRowRequest $request, Business $business, Upload $upload, AddStatementRow $addStatementRow): JsonResponse
    {
        abort_unless($upload->wasRead(), 409, __('Wait until the statement has been read before changing its rows.'));

        $transaction = $addStatementRow->handle($upload, $request->newRow(), $request->user());

        return (new TransactionResource($transaction->load('category')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Correct a row. Send only the details that change.
     */
    public function update(UpdateTransactionRequest $request, Business $business, Transaction $transaction, CorrectTransaction $correctTransaction): TransactionResource
    {
        $this->ensureNotBeingRead($transaction);

        return new TransactionResource(
            $correctTransaction->handle($transaction, $request->details(), $request->user())->load(['category', 'matchedTransaction'])
        );
    }

    /**
     * Delete a row that isn't really on the statement.
     */
    public function destroy(Request $request, Business $business, Transaction $transaction, DeleteStatementRow $deleteStatementRow): Response
    {
        Gate::authorize('manageStatements', $business);
        $this->ensureNotBeingRead($transaction);

        $deleteStatementRow->handle($transaction, $request->user());

        return response()->noContent();
    }

    /**
     * File a row under a category, or take it out of one.
     *
     * When other rows look like this one, meta.similar suggests a phrase and
     * says how many rows a rule with it would file now (POST category-rules).
     */
    public function category(UpdateTransactionCategoryRequest $request, Business $business, Transaction $transaction, SetCategory $setCategory): TransactionResource
    {
        $category = $request->category();
        $setCategory->handle([$transaction], $category);

        $resource = new TransactionResource($transaction->refresh()->load('category'));

        $phrase = $category === null ? null : DescriptionMatcher::suggestPhrase($transaction->narration);
        $similar = $phrase === null ? 0 : RememberCategoryRule::matching($business, $transaction->direction, $phrase, $category)->count();

        if ($similar > 0) {
            $resource->additional(['meta' => ['similar' => [
                'phrase' => $phrase,
                'direction' => $transaction->direction->value,
                'count' => $similar,
            ]]]);
        }

        return $resource;
    }

    /**
     * File several rows under one category.
     */
    public function categorise(CategoriseTransactionsRequest $request, Business $business, SetCategory $setCategory): JsonResponse
    {
        $count = $setCategory->handle($request->transactions(), $request->category());

        return response()->json(['data' => ['categorised' => $count]]);
    }

    /**
     * Refuse to change a row while its statement is being read again,
     * because reading replaces the rows.
     */
    private function ensureNotBeingRead(Transaction $transaction): void
    {
        abort_if($transaction->upload?->isBeingRead() === true, 409, __('Wait until the statement has been read before changing its rows.'));
    }
}
