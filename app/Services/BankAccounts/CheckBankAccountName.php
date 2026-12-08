<?php

namespace App\Services\BankAccounts;

use App\Enums\AccountNameCheckStatus;
use App\Integrations\Paystack\PaystackClient;
use App\Models\Bank;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Ask the bank, through Paystack, whose name is on an account number.
 *
 * Confirmed and not-found answers are remembered for a few minutes, so adding
 * the account straight after looking it up doesn't ask Paystack twice. Failures
 * are not remembered. Account holders' names are never logged.
 */
class CheckBankAccountName
{
    public function __construct(private PaystackClient $paystack) {}

    public function handle(Bank $bank, string $accountNumber): AccountNameCheck
    {
        if (! $bank->supportsNameCheck()) {
            return new AccountNameCheck(AccountNameCheckStatus::Skipped, $bank);
        }

        // Hashed, so account numbers don't sit in the cache keys.
        $cacheKey = 'bank-account-name:'.hash('sha256', $bank->id.':'.$accountNumber);

        $remembered = Cache::get($cacheKey);

        if (is_array($remembered)) {
            return new AccountNameCheck(AccountNameCheckStatus::from($remembered['status']), $bank, $remembered['account_name']);
        }

        $check = $this->ask($bank, $accountNumber);

        if (in_array($check->status, [AccountNameCheckStatus::Verified, AccountNameCheckStatus::NotFound], true)) {
            Cache::put(
                $cacheKey,
                ['status' => $check->status->value, 'account_name' => $check->accountName],
                now()->addMinutes(config()->integer('banks.name_checks.remember_minutes')),
            );
        }

        return $check;
    }

    /**
     * Call Paystack and turn its answer, or its failure, into a check result.
     */
    private function ask(Bank $bank, string $accountNumber): AccountNameCheck
    {
        try {
            $accountName = $this->paystack->resolveAccountName($accountNumber, $bank->code);
        } catch (RequestException $exception) {
            if ($exception->response->status() === 422) {
                return new AccountNameCheck(AccountNameCheckStatus::NotFound, $bank);
            }

            Log::warning('Paystack could not check an account name.', [
                'bank' => $bank->slug,
                'status' => $exception->response->status(),
                'paystack_message' => $exception->response->json('message'),
            ]);

            return new AccountNameCheck(AccountNameCheckStatus::Unavailable, $bank);
        } catch (ConnectionException) {
            Log::warning('Paystack could not be reached to check an account name.', ['bank' => $bank->slug]);

            return new AccountNameCheck(AccountNameCheckStatus::Unavailable, $bank);
        } catch (RuntimeException $exception) {
            // The secret key is missing: a set-up problem worth hearing about, but adding the account still works.
            report($exception);

            return new AccountNameCheck(AccountNameCheckStatus::Unavailable, $bank);
        }

        if ($accountName === '') {
            return new AccountNameCheck(AccountNameCheckStatus::Unavailable, $bank);
        }

        return new AccountNameCheck(AccountNameCheckStatus::Verified, $bank, $accountName);
    }
}
