<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\BankResource;
use App\Models\Bank;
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
            'bankAccounts' => $business->bankAccounts()->with('bank')->orderBy('id')->get(),
            'banks' => $canManageBankAccounts
                ? Bank::forPicker()->map(fn (Bank $bank): array => [
                    ...(new BankResource($bank))->resolve($request),
                    'initials' => $bank->initials(),
                    'badge_colour' => $bank->badgeColour(),
                ])
                : collect(),
            'openAddOnLoad' => $canManageBankAccounts && $request->boolean('add'),
        ]);
    }
}
