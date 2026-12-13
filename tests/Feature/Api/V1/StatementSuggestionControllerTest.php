<?php

use App\Enums\BusinessRole;
use App\Enums\TransactionDirection;
use App\Enums\UploadStatus;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\Upload;
use App\Models\User;
use App\Services\Categories\SeedDefaultCategories;
use Illuminate\Support\Facades\Exceptions;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->business = Business::factory()->withMember($this->owner)->create();
    Subscription::factory()->for($this->business)->create();
    app(SeedDefaultCategories::class)->handle($this->business);
    $this->account = BankAccount::factory()->for($this->business)->create();
    $this->statement = Upload::factory()->for($this->business)->create(['bank_account_id' => $this->account->id, 'status' => UploadStatus::Completed, 'processed_at' => now()]);
    $this->row = fn (string $narration, TransactionDirection $direction, array $attributes = []) => Transaction::factory()->for($this->account)->create([
        'upload_id' => $this->statement->id, 'narration' => $narration, 'direction' => $direction, ...$attributes,
    ]);
    $this->category = fn (string $name) => $this->business->categories()->where('name', $name)->sole();
});

describe('asking for suggestions', function () {
    it('suggests categories for the statement’s rows', function () {
        $sale = ($this->row)('TRF FROM ADA OKAFOR', TransactionDirection::Credit);
        $this->categorySuggester->answers = ['TRF FROM ADA OKAFOR' => 'Sales'];

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.statements.suggestions.store', [$this->business, $this->statement]))
            ->assertOk()
            ->assertExactJson(['data' => ['suggested' => 1]]);

        expect($sale->refresh()->suggestedCategory->name)->toBe('Sales');

        $this->actingAs($this->owner)
            ->getJson(route('api.v1.businesses.statements.transactions', [$this->business, $this->statement]))
            ->assertJsonPath('data.0.suggested_category.name', 'Sales')
            ->assertJsonPath('data.0.category', null);
    });

    it('says so when the AI can’t be reached, or suggestions are off', function (Closure $breakIt, string $message) {
        Exceptions::fake();
        ($this->row)('TRF FROM ADA OKAFOR', TransactionDirection::Credit);
        $breakIt($this->categorySuggester);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.statements.suggestions.store', [$this->business, $this->statement]))
            ->assertServiceUnavailable()
            ->assertJsonPath('message', $message);
    })->with([
        'unreachable' => [fn ($suggester) => $suggester->failure = new RuntimeException('down'), 'We couldn’t get suggestions just now. Please try again in a minute.'],
        'switched off' => [fn ($suggester) => $suggester->switchedOn = false, 'Category suggestions are switched off.'],
    ]);

    it('waits until the statement has been read', function () {
        $reading = Upload::factory()->for($this->business)->create(['bank_account_id' => $this->account->id]);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.statements.suggestions.store', [$this->business, $reading]))
            ->assertConflict();
    });

    it('is limited to a few requests a minute', function () {
        foreach (range(1, 3) as $attempt) {
            $this->actingAs($this->owner)->postJson(route('api.v1.businesses.statements.suggestions.store', [$this->business, $this->statement]))->assertOk();
        }

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.statements.suggestions.store', [$this->business, $this->statement]))
            ->assertTooManyRequests();
    });
});

describe('accepting suggestions', function () {
    it('files every row under its suggested category', function () {
        $sale = ($this->row)('TRF FROM ADA', TransactionDirection::Credit, ['suggested_category_id' => ($this->category)('Sales')->id]);
        $diesel = ($this->row)('TOTAL FUEL', TransactionDirection::Debit, ['suggested_category_id' => ($this->category)('Diesel & power')->id]);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.statements.suggestions.accept', [$this->business, $this->statement]))
            ->assertOk()
            ->assertExactJson(['data' => ['categorised' => 2]]);

        expect($sale->refresh()->category->name)->toBe('Sales')
            ->and($diesel->refresh()->category->name)->toBe('Diesel & power');
    });
});

describe('who can', function () {
    it('keeps staff and outsiders out', function (Closure $member, int $status) {
        $user = $member($this->business);

        $this->actingAs($user)
            ->postJson(route('api.v1.businesses.statements.suggestions.accept', [$this->business, $this->statement]))
            ->assertStatus($status);
    })->with([
        'staff' => [fn (Business $business) => tap(User::factory()->create(), fn (User $user) => $business->users()->attach($user, ['role' => BusinessRole::Staff])), 403],
        'outsider' => [fn () => User::factory()->create(), 404],
    ]);

    it('needs an active plan', function () {
        $this->business->subscription->update(['status' => 'expired']);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.statements.suggestions.store', [$this->business, $this->statement]))
            ->assertPaymentRequired();
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.statements.suggestions.accept', [$this->business, $this->statement]))
            ->assertPaymentRequired();
    });
});
