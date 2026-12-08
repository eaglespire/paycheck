<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Business;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class ActivityController extends Controller
{
    /**
     * Show who did what in the business, newest first, grouped by day.
     * Only the owner and the accountant can see it.
     */
    public function __invoke(Business $business): View
    {
        Gate::authorize('viewActivity', $business);

        $entries = $business->auditLogs()->with('actor')->latest('id')->cursorPaginate(30);

        return view('businesses.activity', [
            'business' => $business,
            'entries' => $entries,
            'days' => collect($entries->items())->groupBy(fn (AuditLog $entry): string => $entry->happenedAt()->toDateString()),
        ]);
    }
}
