<?php

namespace App\Services\Transfers;

use App\Enums\AuditEvent;
use App\Enums\CategoryKind;
use App\Enums\CategorySource;
use App\Enums\TransactionDirection;
use App\Models\Business;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;

/**
 * Pair money out of one of the business's accounts with the same money into
 * another, and file both under "Between own accounts", so neither counts as
 * income or spending. Any AI suggestion on either row is dropped.
 *
 * If that category has been renamed, another transfer category is used
 * (never "Reversals & refunds"); if there is none, the rows are paired but
 * left without a category.
 */
class PairTransfer
{
    public const string CategoryName = 'Between own accounts';

    private const string RefundsCategoryName = 'Reversals & refunds';

    /** @var array<int, Category|null> */
    private array $categories = [];

    public function __construct(private RecordActivity $recordActivity) {}

    /**
     * Pair the two rows. When a person confirmed the pair, it's logged.
     */
    public function handle(Business $business, Transaction $one, Transaction $other, ?User $actor = null): void
    {
        $category = $this->category($business);

        DB::transaction(function () use ($business, $one, $other, $category, $actor): void {
            foreach ([[$one, $other], [$other, $one]] as [$row, $partner]) {
                $attributes = [
                    'matched_transaction_id' => $partner->id,
                    'category_id' => $category?->id,
                    'category_source' => $category === null ? null : CategorySource::Matched,
                    'suggested_category_id' => null,
                ];

                Transaction::query()->whereKey($row->id)->update([
                    ...$attributes,
                    'category_source' => $attributes['category_source']?->value,
                ]);

                $row->forceFill($attributes)->unsetRelation('category')->unsetRelation('matchedTransaction');
            }

            if ($actor !== null) {
                [$out, $in] = $one->direction === TransactionDirection::Debit ? [$one, $other] : [$other, $one];

                $this->recordActivity->handle(AuditEvent::TransferMatched, $business, $out, self::auditProperties($out, $in), $actor);
            }
        });
    }

    /**
     * Get what the activity log says about a pair: the amount, and the
     * accounts it left and arrived in.
     *
     * @return array{amount: string, from: string, to: string, date: string}
     */
    public static function auditProperties(Transaction $out, Transaction $in): array
    {
        return [
            'amount' => Transaction::formatNaira($out->amount_kobo),
            'from' => $out->bankAccount()->withTrashed()->first()?->auditLabel() ?? '',
            'to' => $in->bankAccount()->withTrashed()->first()?->auditLabel() ?? '',
            'date' => $out->transacted_on->toDateString(),
        ];
    }

    /**
     * Get the category transfers between own accounts are filed under.
     */
    private function category(Business $business): ?Category
    {
        if (array_key_exists($business->id, $this->categories)) {
            return $this->categories[$business->id];
        }

        $transfers = $business->categories()->active()->where('kind', CategoryKind::Transfer)->orderBy('id')->get();
        $named = fn (string $name) => fn (Category $category): bool => mb_strtolower($category->name) === mb_strtolower($name);

        return $this->categories[$business->id] = $transfers->first($named(self::CategoryName))
            ?? $transfers->reject($named(self::RefundsCategoryName))->first();
    }
}
