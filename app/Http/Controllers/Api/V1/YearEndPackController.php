<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\Money\BuildYearEndPack;
use App\Services\Money\SummariseMoney;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The year-end pack as an Excel file. Pass `year` (the calendar year the
 * financial year starts in) for an earlier one.
 */
class YearEndPackController extends Controller
{
    public function __invoke(Request $request, Business $business, SummariseMoney $summariseMoney, BuildYearEndPack $buildYearEndPack): BinaryFileResponse
    {
        Gate::authorize('manageStatements', $business);

        $pack = $buildYearEndPack->handle($summariseMoney->handle($business, $request->integer('year') ?: null), $request->user());

        return response()->download($pack['path'], $pack['filename'])->deleteFileAfterSend();
    }
}
