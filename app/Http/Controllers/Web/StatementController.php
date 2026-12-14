<?php

namespace App\Http\Controllers\Web;

use App\Enums\CategorySource;
use App\Enums\TransactionSource;
use App\Enums\UploadType;
use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Upload;
use App\Services\Categories\CategorySuggester;
use App\Services\Transfers\TransferCandidates;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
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
        $importable = $bankAccounts->filter(fn (BankAccount $bankAccount): bool => $bankAccount->bank->supportsStatementImport())->values();

        return view('businesses.statements', [
            'business' => $business,
            'statements' => $business->uploads()
                ->where('type', UploadType::BankStatement)
                ->with(['bankAccount' => fn ($query) => $query->withTrashed()->with('bank'), 'uploader'])
                ->latest()
                ->latest('id')
                ->get(),
            'bankAccounts' => $importable,
            // The Money page links a missing month here with its account chosen.
            'chosenAccount' => $importable->firstWhere('ulid', $request->query('account'))->ulid
                ?? ($importable->count() === 1 ? $importable->first()?->ulid : null),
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
    public function show(Request $request, Business $business, Upload $upload, CategorySuggester $suggester): View
    {
        $upload->load(['bankAccount' => fn ($query) => $query->withTrashed()->with('bank'), 'uploader']);

        $transactions = $upload->wasRead()
            ? $upload->transactions()
                ->with(['category', 'suggestedCategory', 'matchedTransaction' => fn ($query) => $query->withTrashed()->with(['upload', 'bankAccount' => fn ($query) => $query->withTrashed()->with('bank')])])
                ->orderBy('transacted_on')
                ->orderBy('id')
                ->paginate(250)
            : null;

        return view('businesses.statement', [
            'business' => $business,
            'statement' => $upload,
            'transactions' => $transactions,
            'rows' => $transactions === null ? [] : $this->rows($business, $upload, $transactions->getCollection()),
            'categories' => $business->categories()->active()->orderBy('name')->get(),
            'categorised' => $upload->transactions()->whereNotNull('category_id')->count(),
            'transfersMatched' => $upload->transactions()->whereNotNull('matched_transaction_id')->count(),
            'canEdit' => $business->hasActiveSubscription(),
            'canSuggest' => $suggester->enabled(),
            'canDelete' => $request->user()->can('deleteStatements', $business),
            'balances' => $transactions === null ? [] : $this->balances($upload, $transactions->getCollection()),
        ]);
    }

    /**
     * The running balance through the period, for the chart: the opening
     * balance, then the balance after each row that shows one.
     *
     * @param  Collection<int, Transaction>  $transactions
     * @return list<int>
     */
    private function balances(Upload $upload, Collection $transactions): array
    {
        $balances = $upload->opening_balance_kobo === null ? [] : [$upload->opening_balance_kobo];

        foreach ($transactions as $transaction) {
            if ($transaction->balance_after_kobo !== null) {
                $balances[] = $transaction->balance_after_kobo;
            }
        }

        return $balances;
    }

    /**
     * The rows as the page's script needs them: values for the edit form,
     * labels for showing, whether the balance check flagged the row, and the
     * other half of a transfer between own accounts, paired or possible.
     *
     * @param  Collection<int, Transaction>  $transactions
     * @return list<array<string, mixed>>
     */
    private function rows(Business $business, Upload $upload, Collection $transactions): array
    {
        $unpaired = $transactions->filter(fn (Transaction $transaction): bool => $transaction->matched_transaction_id === null
            && $transaction->category_source !== CategorySource::Manual);
        $candidates = TransferCandidates::around($business, $unpaired);

        $flagged = [];
        $mismatches = $upload->summary('balance_check.mismatches');

        foreach (is_array($mismatches) ? $mismatches : [] as $mismatch) {
            $flagged[$mismatch['date'].'|'.$mismatch['shown_kobo']] = true;
        }

        $naira = fn (?int $kobo): ?string => $kobo === null ? null : number_format($kobo / 100, 2, '.', '');

        return array_values($transactions->map(fn (Transaction $transaction): array => [
            'id' => $transaction->ulid,
            'date' => $transaction->transacted_on->toDateString(),
            'dateLabel' => $transaction->transacted_on->translatedFormat('j M Y'),
            'dayLabel' => $transaction->transacted_on->translatedFormat('l, j F Y'),
            'narration' => $transaction->narration,
            'reference' => $transaction->reference,
            'direction' => $transaction->direction->value,
            'amount' => $naira($transaction->amount_kobo),
            'amountKobo' => $transaction->amount_kobo,
            'amountLabel' => Transaction::formatNaira($transaction->amount_kobo),
            'balance' => $naira($transaction->balance_after_kobo),
            'balanceLabel' => $transaction->balance_after_kobo === null ? '—' : Transaction::formatNaira($transaction->balance_after_kobo),
            'category' => $transaction->category?->isArchived() === false ? $transaction->category->ulid : null,
            'archivedCategory' => $transaction->category?->isArchived() === true ? $transaction->category->name : null,
            'categorySource' => $transaction->category_source?->value,
            'suggested' => $this->suggestion($transaction)?->ulid,
            'corrected' => $transaction->corrected_at !== null,
            'added' => $transaction->source === TransactionSource::Manual,
            'flagged' => $transaction->balance_after_kobo !== null
                && isset($flagged[$transaction->transacted_on->toDateString().'|'.$transaction->balance_after_kobo]),
            'transfer' => $this->transfer($business, $transaction),
            'possibleTransfers' => $unpaired->contains($transaction) ? $this->possibleTransfers($candidates, $transaction) : [],
        ])->all());
    }

    /**
     * The other half of a transfer between own accounts, for the row's
     * "Moved to" or "Moved from" link.
     *
     * @return array{account: string, dateLabel: string, url: string|null}|null
     */
    private function transfer(Business $business, Transaction $transaction): ?array
    {
        $other = $transaction->matchedTransaction;

        if ($other === null) {
            return null;
        }

        return [
            'account' => $other->bankAccount->auditLabel(),
            'dateLabel' => $other->transacted_on->translatedFormat('j M Y'),
            'url' => $other->upload === null || $other->trashed()
                ? null
                : route('businesses.statements.show', [$business, $other->upload]).'#row-'.$other->ulid,
        ];
    }

    /**
     * The rows that might be the other half of this one, for a person to
     * confirm, when matching wasn't sure enough to pair them itself.
     *
     * @return list<array{id: string, account: string, dateLabel: string}>
     */
    private function possibleTransfers(TransferCandidates $candidates, Transaction $transaction): array
    {
        return array_map(fn (array $candidate): array => [
            'id' => $candidate['transaction']->ulid,
            'account' => $candidate['transaction']->bankAccount->auditLabel(),
            'dateLabel' => $candidate['transaction']->transacted_on->translatedFormat('j M Y'),
        ], array_slice($candidates->for($transaction), 0, 3));
    }

    /**
     * The AI's suggestion for a row, while it still has no category and the
     * suggestion is one it could be filed under.
     */
    private function suggestion(Transaction $transaction): ?Category
    {
        $suggested = $transaction->suggestedCategory;

        return $transaction->category_id === null && $suggested !== null && ! $suggested->isArchived() && $suggested->fits($transaction->direction)
            ? $suggested
            : null;
    }
}
