<?php

namespace App\Services\Banks;

use App\Integrations\Paystack\PaystackClient;
use App\Models\Bank;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Bring the banks table in line with Paystack's bank list.
 *
 * New banks are added and changed ones updated. Banks Paystack no longer
 * lists are marked inactive, never deleted, so existing accounts keep them.
 */
class SyncBanks
{
    public function __construct(private PaystackClient $paystack) {}

    /**
     * @return array{added: int, updated: int, deactivated: int, total: int}
     */
    public function handle(): array
    {
        $listed = array_values(array_filter(
            $this->paystack->listBanks(),
            fn (array $bank): bool => ! ($bank['is_deleted'] ?? false),
        ));

        // An empty answer is almost certainly a Paystack problem, not every bank closing.
        if ($listed === []) {
            throw new RuntimeException('Paystack returned no banks, so nothing was changed.');
        }

        return DB::transaction(function () use ($listed): array {
            $added = 0;
            $updated = 0;

            foreach ($listed as $listedBank) {
                $bank = Bank::query()->updateOrCreate(['slug' => $listedBank['slug']], [
                    'name' => trim($listedBank['name']),
                    'code' => $listedBank['code'],
                    'currency' => $listedBank['currency'] ?? 'NGN',
                    'paystack_id' => $listedBank['id'],
                    'is_active' => (bool) ($listedBank['active'] ?? true),
                    'supports_transfer' => (bool) ($listedBank['supports_transfer'] ?? true),
                ]);

                if ($bank->wasRecentlyCreated) {
                    $added++;
                } elseif ($bank->wasChanged()) {
                    $updated++;
                }
            }

            $deactivated = Bank::query()
                ->where('is_active', true)
                ->whereNotIn('slug', array_column($listed, 'slug'))
                ->update(['is_active' => false]);

            return ['added' => $added, 'updated' => $updated, 'deactivated' => $deactivated, 'total' => count($listed)];
        });
    }
}
