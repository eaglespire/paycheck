<?php

use App\Enums\AuditEvent;
use App\Enums\BusinessRole;
use App\Models\AuditLog;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use App\Services\BankAccounts\AddBankAccount;
use App\Services\BankAccounts\RemoveBankAccount;
use App\Services\BankAccounts\RenameBankAccount;
use App\Services\Businesses\AcceptInvitation;
use App\Services\Businesses\CancelInvitation;
use App\Services\Businesses\ChangeMemberRole;
use App\Services\Businesses\CreateBusiness;
use App\Services\Businesses\InviteMember;
use App\Services\Businesses\RemoveMember;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->owner = User::factory()->create(['name' => 'Tunde Bakare']);
    $this->actingAs($this->owner);
});

/**
 * Get the only audit log entry, failing if there isn't exactly one.
 */
function soleEntry(): AuditLog
{
    return AuditLog::sole();
}

it('records who did it, the business, the subject and the request details', function () {
    $business = Business::factory()->create();
    request()->server->set('REMOTE_ADDR', '102.89.1.10');
    request()->headers->set('User-Agent', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Chrome/131.0.0.0 Safari/537.36');

    app(RecordActivity::class)->handle(AuditEvent::BusinessCreated, $business, $business, ['label' => 'Bakare Logistics']);

    expect(soleEntry())
        ->business_id->toBe($business->id)
        ->actor_id->toBe($this->owner->id)
        ->subject_type->toBe('business')
        ->subject_id->toBe($business->id)
        ->ip_address->toBe('102.89.1.10')
        ->deviceSummary()->toBe('Chrome on macOS');
});

it('records the creation of a business', function () {
    $business = app(CreateBusiness::class)->handle($this->owner, [
        'type' => 'business', 'name' => 'Bakare Logistics Ltd', 'is_professional_services' => false, 'financial_year_start_month' => 1,
    ]);

    expect(soleEntry())
        ->event->toBe(AuditEvent::BusinessCreated)
        ->business_id->toBe($business->id)
        ->description()->toBe('Tunde Bakare created Bakare Logistics Ltd');
});

describe('team', function () {
    beforeEach(function () {
        $this->business = Business::factory()->withMember($this->owner)->create();
    });

    it('records an invitation, and a second one to the same address as resent', function () {
        $inviteMember = app(InviteMember::class);

        $inviteMember->handle($this->business, $this->owner, 'Bisi@Example.com', BusinessRole::Accountant);
        $inviteMember->handle($this->business, $this->owner, 'bisi@example.com', BusinessRole::Accountant);

        expect(AuditLog::oldest('id')->get()->map->description()->all())->toBe([
            'Tunde Bakare invited bisi@example.com as accountant',
            'Tunde Bakare resent the invitation to bisi@example.com',
        ]);
    });

    it('never stores the invitation link or its token', function () {
        app(InviteMember::class)->handle($this->business, $this->owner, 'bisi@example.com', BusinessRole::Staff);

        expect(soleEntry()->properties)->toEqual(['email' => 'bisi@example.com', 'role' => 'staff']);
    });

    it('records a cancelled invitation', function () {
        $invitation = BusinessInvitation::factory()->for($this->business)->create(['email' => 'bisi@example.com']);

        app(CancelInvitation::class)->handle($invitation);

        expect(soleEntry()->description())->toBe('Tunde Bakare cancelled the invitation to bisi@example.com');
    });

    it('records a new member joining, as that member', function () {
        $bisi = User::factory()->create(['name' => 'Bisi Adeyemi', 'email' => 'bisi@example.com']);
        $invitation = BusinessInvitation::factory()->for($this->business)->create(['email' => 'bisi@example.com', 'role' => BusinessRole::Staff]);

        app(AcceptInvitation::class)->handle($invitation, $bisi);

        expect(soleEntry())
            ->actor_id->toBe($bisi->id)
            ->description()->toBe('Bisi Adeyemi joined as staff');
    });

    it('records a role change, and nothing when the role stays the same', function () {
        $bisi = User::factory()->create(['name' => 'Bisi Adeyemi']);
        $this->business->users()->attach($bisi, ['role' => BusinessRole::Staff]);
        $changeMemberRole = app(ChangeMemberRole::class);

        $changeMemberRole->handle($this->business, $bisi, BusinessRole::Accountant);
        $changeMemberRole->handle($this->business, $bisi, BusinessRole::Accountant);

        expect(soleEntry()->description())->toBe('Tunde Bakare changed Bisi Adeyemi’s role from staff to accountant');
    });

    it('records the owner removing someone differently from someone leaving', function () {
        $bisi = User::factory()->create(['name' => 'Bisi Adeyemi']);
        $ade = User::factory()->create(['name' => 'Ade Okafor']);
        $this->business->users()->attach($bisi, ['role' => BusinessRole::Staff]);
        $this->business->users()->attach($ade, ['role' => BusinessRole::Staff]);

        app(RemoveMember::class)->handle($this->business, $bisi);
        $this->actingAs($ade);
        app(RemoveMember::class)->handle($this->business, $ade);

        expect(AuditLog::oldest('id')->get()->map->description()->all())->toBe([
            'Tunde Bakare removed Bisi Adeyemi from the team',
            'Ade Okafor left the team',
        ]);
    });
});

describe('bank accounts', function () {
    beforeEach(function () {
        $this->business = Business::factory()->withMember($this->owner)->create();
        $this->gtbank = Bank::factory()->slug('guaranty-trust-bank', 'Guaranty Trust Bank')->create();
    });

    it('records an added account with only the last four digits of its number', function () {
        app(AddBankAccount::class)->handle($this->business, $this->gtbank, '0123456789', 'Bakare Logistics Ltd', 'BAKARE LOGISTICS LIMITED');

        $entry = soleEntry();

        expect($entry->description())->toBe('Tunde Bakare added GTBank ··6789')
            ->and($entry->properties['name_verified'])->toBeTrue()
            ->and(json_encode($entry->properties))->not->toContain('0123456789')->not->toContain('BAKARE LOGISTICS LIMITED');
    });

    it('records a removed account being added back', function () {
        BankAccount::factory()->for($this->business)->atBank($this->gtbank)->trashed()->create(['account_number' => '0123456789']);

        app(AddBankAccount::class)->handle($this->business, $this->gtbank, '0123456789', 'Bakare Logistics Ltd');

        expect(soleEntry()->description())->toBe('Tunde Bakare added back GTBank ··6789');
    });

    it('records a rename with the old and new names, and nothing when the name is unchanged', function () {
        $bankAccount = BankAccount::factory()->for($this->business)->atBank($this->gtbank)->create(['account_number' => '0123456789', 'account_name' => 'Main']);

        app(RenameBankAccount::class)->handle($bankAccount, 'Collections');
        app(RenameBankAccount::class)->handle($bankAccount, 'Collections');

        expect(soleEntry()->description())->toBe('Tunde Bakare renamed GTBank ··6789 from “Main” to “Collections”');
    });

    it('records a removed account', function () {
        $bankAccount = BankAccount::factory()->for($this->business)->atBank($this->gtbank)->create(['account_number' => '0123456789']);

        app(RemoveBankAccount::class)->handle($bankAccount);

        expect(soleEntry()->description())->toBe('Tunde Bakare removed GTBank ··6789');
    });

    it('undoes the change when its entry can’t be written', function () {
        $bankAccount = BankAccount::factory()->for($this->business)->atBank($this->gtbank)->create();
        $this->mock(RecordActivity::class)->shouldReceive('handle')->andThrow(new RuntimeException('Database unavailable'));

        expect(fn () => app(RemoveBankAccount::class)->handle($bankAccount))->toThrow(RuntimeException::class);

        expect($bankAccount->fresh()->trashed())->toBeFalse();
    });
});
