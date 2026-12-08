<?php

use App\Jobs\ProcessPaystackEvent;
use App\Models\PaystackEvent;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake();

    $this->payload = (string) json_encode(['event' => 'invoice.update', 'data' => ['invoice_code' => 'INV_1', 'paid' => true]]);
    $this->send = fn (string $payload, ?string $signature) => $this->call('POST', route('webhooks.paystack'), [], [], [], array_filter([
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_PAYSTACK_SIGNATURE' => $signature,
    ]), $payload);
});

it('stores a signed webhook and handles it in the background', function () {
    ($this->send)($this->payload, paystackSignature($this->payload))->assertOk();

    $event = PaystackEvent::sole();

    expect($event->event)->toBe('invoice.update')
        ->and($event->payload_hash)->toBe(hash('sha256', $this->payload))
        ->and($event->data())->toEqual(['invoice_code' => 'INV_1', 'paid' => true]);

    Queue::assertPushed(ProcessPaystackEvent::class, fn (ProcessPaystackEvent $job): bool => $job->paystackEvent->is($event));
});

it('stores a webhook Paystack sends twice only once', function () {
    ($this->send)($this->payload, paystackSignature($this->payload))->assertOk();
    ($this->send)($this->payload, paystackSignature($this->payload))->assertOk();

    expect(PaystackEvent::count())->toBe(1);
    Queue::assertPushed(ProcessPaystackEvent::class, 1);
});

it('rejects a webhook whose body was changed after signing', function () {
    $signature = paystackSignature($this->payload);
    $tampered = str_replace('"paid":true', '"paid":false', $this->payload);

    ($this->send)($tampered, $signature)->assertUnauthorized();

    expect(PaystackEvent::count())->toBe(0);
    Queue::assertNothingPushed();
});

it('rejects a webhook without a signature', function () {
    ($this->send)($this->payload, null)->assertUnauthorized();

    expect(PaystackEvent::count())->toBe(0);
});

it('rejects a webhook signed with another key', function () {
    ($this->send)($this->payload, hash_hmac('sha512', $this->payload, 'sk_test_someone_else'))->assertUnauthorized();

    expect(PaystackEvent::count())->toBe(0);
});

it('refuses webhooks when no Paystack key is set', function () {
    config(['services.paystack.secret_key' => null]);

    ($this->send)($this->payload, 'anything')->assertServiceUnavailable();
});
