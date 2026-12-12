<?php

namespace App\Http\Controllers\Web;

use App\Enums\UploadType;
use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Upload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * StatementIQ's pages. Only the owner and the accountant reach them.
 */
class StatementController extends Controller
{
    /**
     * List the business's statements, with the upload form.
     */
    public function index(Request $request, Business $business): View
    {
        $bankAccounts = $business->bankAccounts()->with('bank')->orderBy('id')->get();

        return view('businesses.statements', [
            'business' => $business,
            'statements' => $business->uploads()
                ->where('type', UploadType::BankStatement)
                ->with(['bankAccount' => fn ($query) => $query->withTrashed()->with('bank'), 'uploader'])
                ->latest()
                ->latest('id')
                ->get(),
            'bankAccounts' => $bankAccounts->filter(fn (BankAccount $bankAccount): bool => $bankAccount->bank->supportsStatementImport())->values(),
            'hasBankAccounts' => $bankAccounts->isNotEmpty(),
            'canUpload' => $business->hasActiveSubscription(),
            'canDelete' => $request->user()->can('deleteStatements', $business),
            'uploadsPerMonth' => $business->statementUploadsPerMonth(),
            'uploadsThisMonth' => $business->statementUploadsThisMonth(),
            'openUploadOnLoad' => $request->boolean('upload'),
        ]);
    }

    /**
     * Show one statement: how reading went, the balance check and its rows.
     */
    public function show(Request $request, Business $business, Upload $upload): View
    {
        $upload->load(['bankAccount' => fn ($query) => $query->withTrashed()->with('bank'), 'uploader']);

        return view('businesses.statement', [
            'business' => $business,
            'statement' => $upload,
            'transactions' => $upload->wasRead()
                ? $upload->transactions()->orderBy('transacted_on')->orderBy('id')->paginate(250)
                : null,
            'canDelete' => $request->user()->can('deleteStatements', $business),
        ]);
    }
}
