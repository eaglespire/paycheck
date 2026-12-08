<?php

use App\Models\Bank;
use App\Models\BankAccount;
use App\Services\Banks\SyncBanks;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function () {
    config()->set('services.paystack.secret_key', 'sk_test_fake');
    config()->set('services.paystack.base_url', 'https://api.paystack.co');
    Http::preventStrayRequests();
    Sleep::fake();
});

/**
 * Build a bank the way Paystack's /bank endpoint returns it.
 *
 * @return array<string, mixed>
 */
function paystackBank(int $id, string $slug, string $name, string $code, string $currency = 'NGN', bool $active = true): array
{
    return ['id' => $id, 'name' => $name, 'slug' => $slug, 'code' => $code, 'currency' => $currency, 'active' => $active, 'is_deleted' => false, 'type' => 'nuban'];
}

it('adds every bank from Paystack, following the cursor across pages', function () {
    Http::fake([
        'api.paystack.co/bank?*next=page-2*' => Http::response(['status' => true, 'data' => [
            paystackBank(65, 'zenith-bank-usd', 'Zenith Bank', '057', 'USD'),
        ], 'meta' => ['next' => null]]),
        'api.paystack.co/bank?*' => Http::response(['status' => true, 'data' => [
            paystackBank(9, 'guaranty-trust-bank', 'Guaranty Trust Bank', '058'),
            paystackBank(21, 'zenith-bank', 'Zenith Bank', '057'),
        ], 'meta' => ['next' => 'page-2']]),
    ]);

    $result = app(SyncBanks::class)->handle();

    expect($result)->toBe(['added' => 3, 'updated' => 0, 'deactivated' => 0, 'total' => 3])
        ->and(Bank::where('slug', 'zenith-bank-usd')->sole())
        ->code->toBe('057')
        ->currency->toBe('USD')
        ->paystack_id->toBe(65);

    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer sk_test_fake')
        && $request['country'] === 'nigeria');
});

it('updates changed banks and marks banks Paystack no longer lists as inactive, without deleting them', function () {
    $renamed = Bank::factory()->slug('guaranty-trust-bank', 'GT Bank Plc')->create(['code' => '058']);
    $closed = Bank::factory()->slug('heritage-bank', 'Heritage Bank')->create();
    $account = BankAccount::factory()->atBank($closed)->create();

    Http::fake(['api.paystack.co/bank?*' => Http::response(['status' => true, 'data' => [
        paystackBank(9, 'guaranty-trust-bank', 'Guaranty Trust Bank', '058'),
    ], 'meta' => ['next' => null]])]);

    $result = app(SyncBanks::class)->handle();

    expect($result)->toBe(['added' => 0, 'updated' => 1, 'deactivated' => 1, 'total' => 1])
        ->and($renamed->fresh()->name)->toBe('Guaranty Trust Bank')
        ->and($closed->fresh()->is_active)->toBeFalse()
        ->and($account->fresh()->bank->is($closed))->toBeTrue();
});

it('changes nothing when Paystack returns an empty list', function () {
    $bank = Bank::factory()->create();
    Http::fake(['api.paystack.co/bank?*' => Http::response(['status' => true, 'data' => [], 'meta' => ['next' => null]])]);

    expect(fn () => app(SyncBanks::class)->handle())->toThrow(RuntimeException::class, 'Paystack returned no banks');

    expect($bank->fresh()->is_active)->toBeTrue();
});

it('changes nothing when Paystack returns an error', function () {
    $bank = Bank::factory()->create();
    Http::fake(['api.paystack.co/bank?*' => Http::response(['status' => false, 'message' => 'Invalid key'], 401)]);

    expect(fn () => app(SyncBanks::class)->handle())->toThrow(RequestException::class);

    expect($bank->fresh()->is_active)->toBeTrue();
});

it('refuses to call Paystack without a secret key', function () {
    config()->set('services.paystack.secret_key', null);

    expect(fn () => app(SyncBanks::class)->handle())->toThrow(RuntimeException::class, 'PAYSTACK_SECRET_KEY');
});

it('reports the result from the banks:sync command', function () {
    Http::fake(['api.paystack.co/bank?*' => Http::response(['status' => true, 'data' => [
        paystackBank(9, 'guaranty-trust-bank', 'Guaranty Trust Bank', '058'),
    ], 'meta' => ['next' => null]])]);

    $this->artisan('banks:sync')
        ->expectsOutputToContain('Synced 1 banks from Paystack: 1 added, 0 updated, 0 no longer listed.')
        ->assertSuccessful();
});

it('fails the banks:sync command without changing anything when Paystack is down', function () {
    Http::fake(['api.paystack.co/bank?*' => Http::response('', 503)]);

    $this->artisan('banks:sync')
        ->expectsOutputToContain('Could not sync banks')
        ->assertFailed();
});

it('records which banks take transfers, so their account names can be checked', function () {
    Http::fake(['api.paystack.co/bank?*' => Http::response(['status' => true, 'data' => [
        paystackBank(9, 'guaranty-trust-bank', 'Guaranty Trust Bank', '058'),
        [...paystackBank(400, 'tiny-mfb', 'Tiny MFB', '50999'), 'supports_transfer' => false],
    ], 'meta' => ['next' => null]])]);

    app(SyncBanks::class)->handle();

    expect(Bank::where('slug', 'guaranty-trust-bank')->sole()->supports_transfer)->toBeTrue()
        ->and(Bank::where('slug', 'tiny-mfb')->sole()->supports_transfer)->toBeFalse();
});
