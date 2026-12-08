<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RemoveClientRequest;
use App\Models\Business;
use App\Services\Practices\UnlinkPractice;
use Illuminate\Http\Response;

/**
 * The accounting practice that manages a business.
 */
class PracticeController extends Controller
{
    /**
     * Remove the practice, so its people lose access. Needs the business owner's password.
     */
    public function destroy(RemoveClientRequest $request, Business $business, UnlinkPractice $unlinkPractice): Response
    {
        abort_if($business->practice_id === null, 404);

        $unlinkPractice->handle($business, $request->user());

        return response()->noContent();
    }
}
