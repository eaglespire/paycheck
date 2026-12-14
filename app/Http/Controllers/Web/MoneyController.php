<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\Money\SummariseMoney;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The Money page: turnover against the small-company threshold, which
 * months each account has statements for, and income month by month.
 * Only the owner and the accountant reach it.
 */
class MoneyController extends Controller
{
    public function __invoke(Request $request, Business $business, SummariseMoney $summariseMoney): View
    {
        return view('businesses.money', [
            'business' => $business,
            'summary' => $summariseMoney->handle($business, $request->integer('year') ?: null),
        ]);
    }
}
