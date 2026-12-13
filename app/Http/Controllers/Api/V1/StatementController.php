<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UploadType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreStatementRequest;
use App\Http\Resources\V1\StatementResource;
use App\Http\Resources\V1\TransactionResource;
use App\Models\Business;
use App\Models\Upload;
use App\Services\Statements\DeleteStatement;
use App\Services\Statements\UploadStatement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * A business's bank statements. Routes are scoped, so {upload} always
 * belongs to {business}, and deleted statements are not found.
 */
class StatementController extends Controller
{
    /**
     * List the statements, newest first.
     */
    public function index(Business $business): AnonymousResourceCollection
    {
        Gate::authorize('manageStatements', $business);

        return StatementResource::collection(
            $business->uploads()
                ->where('type', UploadType::BankStatement)
                ->with(['bankAccount', 'uploader'])
                ->latest()
                ->latest('id')
                ->paginate(50)
        );
    }

    /**
     * Upload a statement. It is read in the background: check its status
     * until it is no longer "pending" or "processing".
     *
     * Uploading a file that's already here returns the earlier upload with a
     * 200 instead of reading it again.
     */
    public function store(StoreStatementRequest $request, Business $business, UploadStatement $uploadStatement): JsonResponse
    {
        $existing = $request->alreadyUploaded();

        if ($existing !== null) {
            return (new StatementResource($existing->load(['bankAccount', 'uploader'])))
                ->additional(['meta' => ['duplicate' => true, 'flash' => __('You’ve already uploaded this statement. Here it is.')]])
                ->response();
        }

        $bankAccount = $request->bankAccount();
        abort_if($bankAccount === null, 422);

        $upload = $uploadStatement->handle($business, $request->user(), $bankAccount, $request->statementFile());

        return (new StatementResource($upload->load(['bankAccount', 'uploader'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show a statement and what reading it found.
     */
    public function show(Business $business, Upload $upload): StatementResource
    {
        Gate::authorize('manageStatements', $business);

        return new StatementResource($upload->load(['bankAccount', 'uploader']));
    }

    /**
     * List the rows saved from a statement, oldest first.
     */
    public function transactions(Request $request, Business $business, Upload $upload): AnonymousResourceCollection
    {
        Gate::authorize('manageStatements', $business);

        return TransactionResource::collection(
            $upload->transactions()->with(['category', 'suggestedCategory', 'matchedTransaction' => fn ($query) => $query->withTrashed()])->orderBy('transacted_on')->orderBy('id')->paginate(200)
        );
    }

    /**
     * Delete a statement and the rows read from it.
     */
    public function destroy(Request $request, Business $business, Upload $upload, DeleteStatement $deleteStatement): Response
    {
        Gate::authorize('deleteStatements', $business);

        abort_if($upload->isBeingRead(), 409, __('Wait until the statement has been read before deleting it.'));

        $deleteStatement->handle($upload, $request->user());

        return response()->noContent();
    }
}
