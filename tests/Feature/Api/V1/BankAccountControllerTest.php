<?php

use App\Enums\BusinessRole;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Transaction;
use App\Models\User;

describe('index', function () {
    it('returns 401 for a guest', function () {
        $business = Business::factory()->create();

        $this->getJson(route('api.v1.businesses.bank-accounts.index', $business))->assertUnauthorized();
    });

    it('returns 404 for a business the user does not belong to', function () {
        $business = Business::factory()->create();
        BankAccount::factory()->for($business)->create();

        $this->actingAs(User::factory()->create())
            ->getJson(route('api.v1.businesses.bank-accounts.index', $business))
            ->assertNotFound();
    });

    it('lists the business’s accounts in the order they were added, to any member', function () {
        $staff = User::factory()->create();
        $business = Business::factory()->withMember($staff, BusinessRole::Staff)->create();
        $first = BankAccount::factory()->for($business)->atBank('gtbank')->create([
            'account_name' => 'Bakare Logistics Ltd',
            'account_number' => '0123456789',
        ]);
        $second = BankAccount::factory()->for($business)->atBank('moniepoint')->create();
        BankAccount::factory()->for($business)->trashed()->create();
        BankAccount::factory()->create();

        $this->actingAs($staff)
            ->getJson(route('api.v1.businesses.bank-accounts.index', $business))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0', [
                'id' => $first->ulid,
                'bank' => ['key' => 'gtbank', 'name' => 'GTBank', 'statement_import' => false],
                'account_name' => 'Bakare Logistics Ltd',
                'account_number' => '0123456789',
                'currency' => 'NGN',
                'created_at' => $first->created_at->toIso8601String(),
            ])
            ->assertJsonPath('data.1.id', $second->ulid);
    });
});

describe('store', function () {
    it('adds an account for the owner or the accountant', function (BusinessRole $role) {
        $user = User::factory()->create();
        $business = Business::factory()->withMember($user, $role)->create();

        $response = $this->actingAs($user)->postJson(route('api.v1.businesses.bank-accounts.store', $business), [
            'bank' => 'gtbank',
            'account_number' => '0123 456-789',
            'account_name' => 'Bakare Logistics Ltd',
        ]);

        $bankAccount = BankAccount::sole();

        $response->assertCreated()
            ->assertJsonPath('data.id', $bankAccount->ulid)
            ->assertJsonPath('data.account_number', '0123456789');

        expect($bankAccount)
            ->business_id->toBe($business->id)
            ->bank->toBe('gtbank')
            ->account_name->toBe('Bakare Logistics Ltd')
            ->currency->toBe('NGN');
    })->with([
        'owner' => BusinessRole::Owner,
        'accountant' => BusinessRole::Accountant,
    ]);

    it('returns 403 for staff', function () {
        $staff = User::factory()->create();
        $business = Business::factory()->withMember($staff, BusinessRole::Staff)->create();

        $this->actingAs($staff)
            ->postJson(route('api.v1.businesses.bank-accounts.store', $business), [
                'bank' => 'gtbank',
                'account_number' => '0123456789',
                'account_name' => 'Bakare Logistics Ltd',
            ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Only the owner or the accountant can change bank accounts.');

        expect(BankAccount::count())->toBe(0);
    });

    it('rejects invalid details', function (array $input, string $field, string $message) {
        $owner = User::factory()->create();
        $business = Business::factory()->withMember($owner)->create();

        $this->actingAs($owner)
            ->postJson(route('api.v1.businesses.bank-accounts.store', $business), [
                'bank' => 'gtbank',
                'account_number' => '0123456789',
                'account_name' => 'Bakare Logistics Ltd',
                ...$input,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field => $message]);
    })->with([
        'missing bank' => [['bank' => null], 'bank', 'Choose the bank.'],
        'bank not in the list' => [['bank' => 'unknown_bank'], 'bank', 'Choose a bank from the list.'],
        'missing account number' => [['account_number' => null], 'account_number', 'Enter the 10-digit account number.'],
        'nine digits' => [['account_number' => '012345678'], 'account_number', 'Enter the 10-digit account number.'],
        'eleven digits' => [['account_number' => '01234567890'], 'account_number', 'Enter the 10-digit account number.'],
        'letters' => [['account_number' => '01234ABCDE'], 'account_number', 'Enter the 10-digit account number.'],
        'missing account name' => [['account_name' => ''], 'account_name', 'Enter the name on the account.'],
    ]);

    it('rejects an account the business already has', function () {
        $owner = User::factory()->create();
        $business = Business::factory()->withMember($owner)->create();
        BankAccount::factory()->for($business)->atBank('gtbank')->create(['account_number' => '0123456789']);

        $this->actingAs($owner)
            ->postJson(route('api.v1.businesses.bank-accounts.store', $business), [
                'bank' => 'gtbank',
                'account_number' => '0123456789',
                'account_name' => 'Bakare Logistics Ltd',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['account_number' => 'This account has already been added.']);

        expect(BankAccount::count())->toBe(1);
    });

    it('restores a removed account with its transactions instead of adding a new one', function () {
        $owner = User::factory()->create();
        $business = Business::factory()->withMember($owner)->create();
        $removed = BankAccount::factory()->for($business)->atBank('gtbank')->trashed()->create([
            'account_number' => '0123456789',
            'account_name' => 'Old name',
        ]);
        $transaction = Transaction::factory()->for($removed)->create();

        $this->actingAs($owner)
            ->postJson(route('api.v1.businesses.bank-accounts.store', $business), [
                'bank' => 'gtbank',
                'account_number' => '0123456789',
                'account_name' => 'Bakare Logistics Ltd',
            ])
            ->assertOk()
            ->assertJsonPath('data.id', $removed->ulid)
            ->assertJsonPath('data.account_name', 'Bakare Logistics Ltd');

        expect(BankAccount::withTrashed()->count())->toBe(1)
            ->and($removed->fresh()->trashed())->toBeFalse()
            ->and($removed->transactions()->pluck('id')->all())->toBe([$transaction->id]);
    });

    it('adds a new account when only another business removed the same one', function () {
        $owner = User::factory()->create();
        $business = Business::factory()->withMember($owner)->create();
        BankAccount::factory()->atBank('gtbank')->trashed()->create(['account_number' => '0123456789']);

        $this->actingAs($owner)
            ->postJson(route('api.v1.businesses.bank-accounts.store', $business), [
                'bank' => 'gtbank',
                'account_number' => '0123456789',
                'account_name' => 'Bakare Logistics Ltd',
            ])
            ->assertCreated();

        expect($business->bankAccounts()->count())->toBe(1);
    });
});

describe('update', function () {
    it('renames the account and ignores any change to the bank or number', function () {
        $accountant = User::factory()->create();
        $business = Business::factory()->withMember($accountant, BusinessRole::Accountant)->create();
        $bankAccount = BankAccount::factory()->for($business)->atBank('gtbank')->create(['account_number' => '0123456789']);

        $this->actingAs($accountant)
            ->patchJson(route('api.v1.businesses.bank-accounts.update', [$business, $bankAccount]), [
                'account_name' => 'Bakare Logistics – Collections',
                'bank' => 'zenith',
                'account_number' => '9876543210',
            ])
            ->assertOk()
            ->assertJsonPath('data.account_name', 'Bakare Logistics – Collections');

        expect($bankAccount->fresh())
            ->account_name->toBe('Bakare Logistics – Collections')
            ->bank->toBe('gtbank')
            ->account_number->toBe('0123456789');
    });

    it('requires a name', function () {
        $owner = User::factory()->create();
        $bankAccount = BankAccount::factory()->for(Business::factory()->withMember($owner))->create();

        $this->actingAs($owner)
            ->patchJson(route('api.v1.businesses.bank-accounts.update', [$bankAccount->business, $bankAccount]), ['account_name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['account_name' => 'Enter the name on the account.']);
    });

    it('returns 403 for staff', function () {
        $staff = User::factory()->create();
        $bankAccount = BankAccount::factory()->for(Business::factory()->withMember($staff, BusinessRole::Staff))->create(['account_name' => 'Original']);

        $this->actingAs($staff)
            ->patchJson(route('api.v1.businesses.bank-accounts.update', [$bankAccount->business, $bankAccount]), ['account_name' => 'Changed'])
            ->assertForbidden();

        expect($bankAccount->fresh()->account_name)->toBe('Original');
    });

    it('returns 404 for an account that belongs to another business', function () {
        $owner = User::factory()->create();
        $business = Business::factory()->withMember($owner)->create();
        $otherAccount = BankAccount::factory()->create(['account_name' => 'Original']);

        $this->actingAs($owner)
            ->patchJson(route('api.v1.businesses.bank-accounts.update', [$business, $otherAccount]), ['account_name' => 'Changed'])
            ->assertNotFound();

        expect($otherAccount->fresh()->account_name)->toBe('Original');
    });

    it('returns 404 for a removed account', function () {
        $owner = User::factory()->create();
        $bankAccount = BankAccount::factory()->for(Business::factory()->withMember($owner))->trashed()->create();

        $this->actingAs($owner)
            ->patchJson(route('api.v1.businesses.bank-accounts.update', [$bankAccount->business, $bankAccount]), ['account_name' => 'Changed'])
            ->assertNotFound();
    });
});

describe('destroy', function () {
    it('removes the account but keeps its transactions', function () {
        $owner = User::factory()->create();
        $bankAccount = BankAccount::factory()->for(Business::factory()->withMember($owner))->create();
        $transaction = Transaction::factory()->for($bankAccount)->create();

        $this->actingAs($owner)
            ->deleteJson(route('api.v1.businesses.bank-accounts.destroy', [$bankAccount->business, $bankAccount]))
            ->assertNoContent();

        expect($bankAccount->fresh()->trashed())->toBeTrue()
            ->and(Transaction::find($transaction->id))->not->toBeNull();
    });

    it('returns 403 for staff', function () {
        $staff = User::factory()->create();
        $bankAccount = BankAccount::factory()->for(Business::factory()->withMember($staff, BusinessRole::Staff))->create();

        $this->actingAs($staff)
            ->deleteJson(route('api.v1.businesses.bank-accounts.destroy', [$bankAccount->business, $bankAccount]))
            ->assertForbidden();

        expect($bankAccount->fresh()->trashed())->toBeFalse();
    });

    it('returns 404 for an account that belongs to another business', function () {
        $owner = User::factory()->create();
        $business = Business::factory()->withMember($owner)->create();
        $otherAccount = BankAccount::factory()->create();

        $this->actingAs($owner)
            ->deleteJson(route('api.v1.businesses.bank-accounts.destroy', [$business, $otherAccount]))
            ->assertNotFound();

        expect($otherAccount->fresh()->trashed())->toBeFalse();
    });
});
