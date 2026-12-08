<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessPaystackEvent;
use App\Models\PaystackEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Receive Paystack's webhooks.
 *
 * Each one is checked against its signature, stored once (Paystack sends some
 * more than once) and handled in the background, so Paystack gets its 200
 * straight away and doesn't retry.
 */
class PaystackWebhookController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $secretKey = config('services.paystack.secret_key');
        $payload = $request->getContent();

        if (! is_string($secretKey) || $secretKey === '') {
            abort(503);
        }

        if (! hash_equals(hash_hmac('sha512', $payload, $secretKey), (string) $request->header('x-paystack-signature'))) {
            abort(401);
        }

        $body = json_decode($payload, true);

        if (! is_array($body) || ! is_string($body['event'] ?? null)) {
            abort(400);
        }

        $hash = hash('sha256', $payload);

        $stored = PaystackEvent::query()->insertOrIgnore([
            'payload_hash' => $hash,
            'event' => mb_substr($body['event'], 0, 100),
            'payload' => $payload,
            'attempts' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($stored > 0) {
            ProcessPaystackEvent::dispatch(PaystackEvent::query()->where('payload_hash', $hash)->sole());
        }

        return response()->noContent(200);
    }
}
