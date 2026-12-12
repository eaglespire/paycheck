<?php

use App\Enums\AuditEvent;
use App\Enums\BusinessRole;
use App\Enums\SubscriptionPlan;
use App\Enums\UploadStatus;
use App\Exceptions\StatementUnreadable;
use App\Models\AuditLog;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');

    $this->owner = User::factory()->create(['name' => 'Bola Ade']);
    $this->business = Business::factory()->withMember($this->owner)->create();
    Subscription::factory()->for($this->business)->create();
    $this->account = BankAccount::factory()->for($this->business)->create(['account_number' => '0123456789']);

    $this->pdf = fn (string $name = 'statement.pdf', string $extra = '') => UploadedFile::fake()->createWithContent(
        $name,
        "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n{$extra}\ntrailer << /Root 1 0 R >>\n%%EOF ".uniqid(),
    );
    $this->upload = fn (array $data = [], ?User $as = null) => $this->actingAs($as ?? $this->owner)->postJson(
        route('api.v1.businesses.statements.store', $this->business),
        ['bank_account' => $this->account->ulid, 'file' => ($this->pdf)(), ...$data],
    );
});

describe('uploading', function () {
    it('stores the PDF privately and reads it', function () {
        $response = ($this->upload)()->assertCreated();

        $upload = Upload::sole();

        $response->assertJsonPath('data.id', $upload->ulid)
            ->assertJsonPath('data.file_name', 'statement.pdf')
            ->assertJsonPath('data.bank_account_id', $this->account->ulid);

        Storage::disk('local')->assertExists($upload->path);
        expect($upload->path)->toStartWith("statements/{$this->business->ulid}/")
            ->and($upload->uploaded_by_id)->toBe($this->owner->id)
            ->and($upload->sha256)->toBe(hash('sha256', Storage::disk('local')->get($upload->path)))
            ->and($upload->fresh()->status)->toBe(UploadStatus::Completed)
            ->and($upload->transactions()->count())->toBe(2)
            ->and(AuditLog::where('event', AuditEvent::StatementUploaded)->sole()->properties)->toBe(['account' => $this->account->auditLabel()]);
    });

    it('lets the accountant upload but not staff', function (BusinessRole $role, int $status) {
        $member = User::factory()->create();
        $this->business->users()->attach($member, ['role' => $role]);

        ($this->upload)([], $member)->assertStatus($status);
    })->with([
        'accountant' => [BusinessRole::Accountant, 201],
        'staff' => [BusinessRole::Staff, 403],
    ]);

    it('hides the business from outsiders', function () {
        ($this->upload)([], User::factory()->create())->assertNotFound();
    });

    it('needs an active plan', function () {
        $this->business->subscription->update(['status' => 'expired']);

        ($this->upload)()->assertStatus(402);
        expect(Upload::count())->toBe(0);
    });

    it('checks the account and the file', function (Closure $data, string $field, string $message) {
        ($this->upload)($data->call($this))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field => $message]);

        expect(Upload::count())->toBe(0)
            ->and(Storage::disk('local')->allFiles())->toBe([]);
    })->with([
        'no account' => [fn () => ['bank_account' => ''], 'bank_account', 'Choose the account this statement is for.'],
        'another business’s account' => [fn () => ['bank_account' => BankAccount::factory()->create()->ulid], 'bank_account', 'Choose one of this business’s accounts.'],
        'a dollar account' => [fn () => ['bank_account' => BankAccount::factory()->for($this->business)->atBank(Bank::factory()->create(['currency' => 'USD']))->create()->ulid], 'bank_account', 'Only naira account statements can be read for now.'],
        'no file' => [fn () => ['file' => null], 'file', 'Choose the statement PDF to upload.'],
        'not a PDF' => [fn () => ['file' => UploadedFile::fake()->createWithContent('statement.png', 'not a pdf')], 'file', 'Choose a PDF file.'],
        'locked with a password' => [fn () => ['file' => ($this->pdf)('locked.pdf', '/Encrypt 5 0 R')], 'file', 'This PDF is locked with a password.'],
        'too large' => [fn () => ['file' => UploadedFile::fake()->create('big.pdf', 10_241, 'application/pdf')], 'file', 'The file is too large. Statements can be up to 10 MB.'],
    ]);

    it('returns the earlier upload of the same file instead of reading it again', function () {
        $file = ($this->pdf)();
        ($this->upload)(['file' => $file])->assertCreated();

        ($this->upload)(['file' => UploadedFile::fake()->createWithContent('again.pdf', $file->getContent())])
            ->assertOk()
            ->assertJsonPath('data.id', Upload::sole()->ulid)
            ->assertJsonPath('meta.duplicate', true)
            ->assertJsonPath('meta.flash', 'You’ve already uploaded this statement. Here it is.');

        expect($this->statementReader->reads)->toHaveCount(1);
    });

    it('lets a file that failed to read be uploaded again', function () {
        $file = ($this->pdf)();
        $this->statementReader->fail(StatementUnreadable::unclear());
        ($this->upload)(['file' => $file])->assertCreated();

        $this->statementReader->failure = null;
        ($this->upload)(['file' => UploadedFile::fake()->createWithContent('again.pdf', $file->getContent())])->assertCreated();

        expect(Upload::count())->toBe(2);
    });
});

describe('the monthly allowance', function () {
    it('gives a trial the Starter plan’s 5 uploads, not counting failed ones but counting deleted ones', function () {
        Upload::factory()->for($this->business)->count(3)->create();
        Upload::factory()->for($this->business)->create()->delete();
        Upload::factory()->for($this->business)->failed()->create();
        Upload::factory()->for($this->business)->create(['created_at' => now()->subMonth()]);

        ($this->upload)()->assertCreated();
        ($this->upload)()
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file' => 'You’ve used all 5 statement uploads in your plan this month.']);
    });

    it('follows the plan', function () {
        $this->business->subscription->update(['status' => 'active', 'plan' => SubscriptionPlan::Business, 'current_period_ends_at' => now()->addMonth()]);
        Upload::factory()->for($this->business)->count(19)->create();

        ($this->upload)()->assertCreated();
        ($this->upload)()->assertUnprocessable();
    });

    it('sets no limit of its own for a client covered by its accounting firm', function () {
        $this->business->subscription->update(['status' => 'expired']);
        $firm = Business::factory()->practice()->create();
        Subscription::factory()->for($firm)->active()->create();
        $this->business->forceFill(['practice_id' => $firm->id])->save();
        Upload::factory()->for($this->business)->count(25)->create();

        ($this->upload)()->assertCreated();
    });
});

describe('viewing', function () {
    it('lists statements, newest first, to the owner and the accountant', function () {
        $older = Upload::factory()->for($this->business)->completed()->create(['created_at' => now()->subDay()]);
        $newer = Upload::factory()->for($this->business)->create();
        Upload::factory()->create();

        $this->actingAs($this->owner)
            ->getJson(route('api.v1.businesses.statements.index', $this->business))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->ulid)
            ->assertJsonPath('data.1.id', $older->ulid);
    });

    it('keeps statements from staff', function () {
        $staff = User::factory()->create();
        $this->business->users()->attach($staff, ['role' => BusinessRole::Staff]);

        $this->actingAs($staff)->getJson(route('api.v1.businesses.statements.index', $this->business))->assertForbidden();
    });

    it('shows a statement with what reading found, and its rows', function () {
        ($this->upload)();
        $upload = Upload::sole();

        $this->getJson(route('api.v1.businesses.statements.show', [$this->business, $upload]))
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.reading.saved', 2)
            ->assertJsonPath('data.reading.balance_check.result', 'passed')
            ->assertJsonPath('data.reading.balance_check.credits_kobo', 5_000_000)
            ->assertJsonPath('data.uploaded_by.name', 'Bola Ade');

        $this->getJson(route('api.v1.businesses.statements.transactions', [$this->business, $upload]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.direction', 'credit')
            ->assertJsonPath('data.0.amount_kobo', 5_000_000)
            ->assertJsonPath('data.1.direction', 'debit');
    });

    it('doesn’t find another business’s statement', function () {
        $other = Upload::factory()->create();

        $this->actingAs($this->owner)
            ->getJson(route('api.v1.businesses.statements.show', [$this->business, $other]))
            ->assertNotFound();
    });
});

describe('deleting', function () {
    it('removes the file and the rows, and logs it', function () {
        ($this->upload)();
        $upload = Upload::sole();

        $this->deleteJson(route('api.v1.businesses.statements.destroy', [$this->business, $upload]))->assertNoContent();

        Storage::disk('local')->assertMissing($upload->path);
        expect($upload->fresh()->trashed())->toBeTrue()
            ->and(Transaction::count())->toBe(0)
            ->and(Transaction::withTrashed()->count())->toBe(2)
            ->and(AuditLog::where('event', AuditEvent::StatementDeleted)->exists())->toBeTrue();
    });

    it('is for the owner only', function () {
        $accountant = User::factory()->create();
        $this->business->users()->attach($accountant, ['role' => BusinessRole::Accountant]);
        $upload = Upload::factory()->for($this->business)->completed()->create();

        $this->actingAs($accountant)
            ->deleteJson(route('api.v1.businesses.statements.destroy', [$this->business, $upload]))
            ->assertForbidden();
    });

    it('waits until the statement has been read', function () {
        $upload = Upload::factory()->for($this->business)->create(['status' => UploadStatus::Processing]);

        $this->actingAs($this->owner)
            ->deleteJson(route('api.v1.businesses.statements.destroy', [$this->business, $upload]))
            ->assertConflict()
            ->assertJsonPath('message', 'Wait until the statement has been read before deleting it.');

        expect($upload->fresh()->trashed())->toBeFalse();
    });
});
