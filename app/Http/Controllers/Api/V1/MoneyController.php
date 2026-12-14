<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\MoneySummaryResource;
use App\Models\Business;
use App\Services\Money\SummariseMoney;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Turnover, month by month figures and statement coverage for a financial
 * year. Pass `year` (the calendar year the financial year starts in) for an
 * earlier one; the current one is returned otherwise.
 */
class MoneyController extends Controller
{
    public function __invoke(Request $request, Business $business, SummariseMoney $summariseMoney): MoneySummaryResource
    {
        Gate::authorize('manageStatements', $business);

        return new MoneySummaryResource($summariseMoney->handle($business, $request->integer('year') ?: null));
    }
}
