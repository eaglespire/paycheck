<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * The banks a business can add an account for, from config/banks.php.
 */
class BankController extends Controller
{
    /**
     * List the supported banks in the order they are configured.
     */
    public function __invoke(): JsonResponse
    {
        $banks = collect(config()->array('banks'))
            ->map(fn (array $bank, string $key): array => [
                'key' => $key,
                'name' => $bank['name'],
                'statement_import' => $bank['statement_import'],
            ])
            ->values();

        return response()->json(['data' => $banks]);
    }
}
