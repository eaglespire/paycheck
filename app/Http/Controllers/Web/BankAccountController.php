<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BankAccountController extends Controller
{
    /**
     * Show a business's bank accounts. Every member can see them; only the
     * owner and the accountant see the controls to change them.
     */
    public function __invoke(Request $request, Business $business): View
    {
        $canManageBankAccounts = $request->user()->can('manageBankAccounts', $business);

        return view('businesses.bank-accounts', [
            'business' => $business,
            'canManageBankAccounts' => $canManageBankAccounts,
            'bankAccounts' => $business->bankAccounts()->orderBy('id')->get(),
            'banks' => collect(config()->array('banks'))->map(fn (array $bank): string => $bank['name']),
            'openAddOnLoad' => $canManageBankAccounts && $request->boolean('add'),
        ]);
    }
}
