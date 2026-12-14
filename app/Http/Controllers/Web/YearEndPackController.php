<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\Money\BuildYearEndPack;
use App\Services\Money\SummariseMoney;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Download the year-end pack (Excel) for the financial year shown on the
 * Money page. Only the owner and the accountant reach it, and it works on
 * a read-only business.
 */
class YearEndPackController extends Controller
{
    public function __invoke(Request $request, Business $business, SummariseMoney $summariseMoney, BuildYearEndPack $buildYearEndPack): BinaryFileResponse
    {
        $pack = $buildYearEndPack->handle($summariseMoney->handle($business, $request->integer('year') ?: null), $request->user());

        return response()->download($pack['path'], $pack['filename'])->deleteFileAfterSend();
    }
}
