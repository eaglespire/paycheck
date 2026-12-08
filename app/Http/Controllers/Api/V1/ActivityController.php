<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\AuditLogResource;
use App\Models\Business;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ActivityController extends Controller
{
    /**
     * List the business's audit log, newest first, 25 at a time. Pass the
     * "next_cursor" from the response as ?cursor= to get older entries.
     */
    public function __invoke(Business $business): AnonymousResourceCollection
    {
        Gate::authorize('viewActivity', $business);

        return AuditLogResource::collection(
            $business->auditLogs()->with('actor')->latest('id')->cursorPaginate(25)
        );
    }
}
