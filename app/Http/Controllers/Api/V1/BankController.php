<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\BankResource;
use App\Models\Bank;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The banks a business can add an account for, from Paystack's list.
 */
class BankController extends Controller
{
    /**
     * List the banks: popular ones first, then the rest A–Z.
     */
    public function __invoke(): AnonymousResourceCollection
    {
        return BankResource::collection(Bank::forPicker());
    }
}
