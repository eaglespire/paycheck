<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Upload;
use App\Services\Categories\AcceptSuggestions;
use App\Services\Categories\CategorySuggester;
use App\Services\Categories\SuggestCategories;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * The AI's suggested categories for a statement's rows. Routes are scoped,
 * so {upload} always belongs to {business}.
 */
class StatementSuggestionController extends Controller
{
    /**
     * Ask for suggestions for the statement's uncategorised rows. Waits for
     * the answer, which takes a few seconds.
     */
    public function store(Business $business, Upload $upload, CategorySuggester $suggester, SuggestCategories $suggestCategories): JsonResponse
    {
        Gate::authorize('manageStatements', $business);
        abort_unless($upload->wasRead(), 409, __('Wait until the statement has been read.'));
        abort_unless($suggester->enabled(), 503, __('Category suggestions are switched off.'));

        try {
            $suggested = $suggestCategories->handle($business, $upload->transactions()->get());
        } catch (Throwable $exception) {
            report($exception);

            abort(503, __('We couldn’t get suggestions just now. Please try again in a minute.'));
        }

        return response()->json(['data' => ['suggested' => $suggested]]);
    }

    /**
     * File every row with a suggestion under its suggested category.
     */
    public function accept(Business $business, Upload $upload, AcceptSuggestions $acceptSuggestions): JsonResponse
    {
        Gate::authorize('manageStatements', $business);
        abort_unless($upload->wasRead(), 409, __('Wait until the statement has been read.'));

        return response()->json(['data' => ['categorised' => $acceptSuggestions->handle($upload)]]);
    }
}
