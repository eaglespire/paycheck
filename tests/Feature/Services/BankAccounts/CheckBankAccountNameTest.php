<?php

use App\Enums\AccountNameCheckStatus;
use App\Models\Bank;
use App\Services\BankAccounts\CheckBankAccountName;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Sleep::fake();
    $this->bank = Bank::factory()->slug('guaranty-trust-bank', 'Guaranty Trust Bank')->create(['code' => '058']);
});

/**
 * Answer Paystack account lookups with the given name.
 */
function paystackResolves(string $accountName): void
{
    Http::fake(['api.paystack.co/bank/resolve*' => Http::response(['status' => true, 'message' => 'Account number resolved', 'data' => [
        'account_number' => '0123456789', 'account_name' => $accountName, 'bank_id' => 9,
    ]])]);
}

it('returns the name the bank holds, tidied of extra spaces', function () {
    paystackResolves('  BAKARE   LOGISTICS LIMITED ');

    $check = app(CheckBankAccountName::class)->handle($this->bank, '0123456789');

    expect($check->status)->toBe(AccountNameCheckStatus::Verified)
        ->and($check->verifiedAccountName())->toBe('BAKARE LOGISTICS LIMITED');
});

it('remembers an answer for a few minutes, then asks again', function () {
    paystackResolves('BAKARE LOGISTICS LIMITED');
    $checkBankAccountName = app(CheckBankAccountName::class);

    $checkBankAccountName->handle($this->bank, '0123456789');
    $this->travel(9)->minutes();
    $remembered = $checkBankAccountName->handle($this->bank, '0123456789');

    expect($remembered->verifiedAccountName())->toBe('BAKARE LOGISTICS LIMITED');
    Http::assertSentCount(1);

    $this->travel(2)->minutes();
    $checkBankAccountName->handle($this->bank, '0123456789');

    Http::assertSentCount(2);
});

it('treats a 422 from Paystack as the bank not finding the number, and remembers it', function () {
    Http::fake(['api.paystack.co/bank/resolve*' => Http::response(['status' => false, 'message' => 'Could not resolve account name. Check parameters or try again.'], 422)]);
    $checkBankAccountName = app(CheckBankAccountName::class);

    $check = $checkBankAccountName->handle($this->bank, '0123456789');
    $checkBankAccountName->handle($this->bank, '0123456789');

    expect($check->status)->toBe(AccountNameCheckStatus::NotFound)
        ->and($check->verifiedAccountName())->toBeNull();
    Http::assertSentCount(1);
});

it('reports Paystack as unavailable on other errors, logs no account details, and asks again next time', function (int $status, string $message) {
    Log::spy();
    Http::fake(['api.paystack.co/bank/resolve*' => Http::response(['status' => false, 'message' => $message], $status)]);
    $checkBankAccountName = app(CheckBankAccountName::class);

    $check = $checkBankAccountName->handle($this->bank, '0123456789');
    $checkBankAccountName->handle($this->bank, '0123456789');

    expect($check->status)->toBe(AccountNameCheckStatus::Unavailable);
    Log::shouldHaveReceived('warning')->withArgs(fn (string $logMessage, array $context): bool => $context['bank'] === 'guaranty-trust-bank'
        && $context['status'] === $status
        && ! str_contains(json_encode($context), '0123456789'));
})->with([
    'test-mode daily limit' => [429, 'Test mode daily limit of 3 live bank resolves exceeded.'],
    'server error' => [503, 'Service unavailable'],
    'bad key' => [401, 'Invalid key'],
]);

it('reports Paystack as unavailable when it can’t be reached', function () {
    Http::fake(['api.paystack.co/bank/resolve*' => fn () => throw new ConnectionException('Timed out')]);

    expect(app(CheckBankAccountName::class)->handle($this->bank, '0123456789')->status)
        ->toBe(AccountNameCheckStatus::Unavailable);
});

it('reports Paystack as unavailable when it answers without a name', function () {
    paystackResolves('   ');

    expect(app(CheckBankAccountName::class)->handle($this->bank, '0123456789')->status)
        ->toBe(AccountNameCheckStatus::Unavailable);
});

it('reports Paystack as unavailable, without failing, when the secret key is missing', function () {
    config(['services.paystack.secret_key' => null]);

    expect(app(CheckBankAccountName::class)->handle($this->bank, '0123456789')->status)
        ->toBe(AccountNameCheckStatus::Unavailable);
    Http::assertNothingSent();
});

it('skips banks whose names can’t be checked without asking Paystack', function (Bank $bank, string $message) {
    $check = app(CheckBankAccountName::class)->handle($bank, '0123456789');

    expect($check->status)->toBe(AccountNameCheckStatus::Skipped)
        ->and($check->message())->toBe($message);
    Http::assertNothingSent();
})->with([
    'dollar account' => [fn () => Bank::factory()->slug('zenith-bank-usd', 'Zenith Bank')->usd()->create(), 'USD accounts can’t be checked automatically.'],
    'bank without transfers' => [fn () => Bank::factory()->slug('tiny-mfb', 'Tiny MFB')->withoutTransfers()->create(), 'Tiny MFB accounts can’t be checked automatically.'],
]);
