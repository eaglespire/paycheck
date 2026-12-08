<?php

namespace Database\Factories;

use App\Models\PaystackEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaystackEvent>
 */
class PaystackEventFactory extends Factory
{
    /**
     * Define the model's default state: an unprocessed webhook.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $payload = ['event' => 'charge.success', 'data' => ['reference' => 'PC-'.strtoupper((string) str()->ulid())]];

        return [
            'payload_hash' => hash('sha256', (string) json_encode($payload)),
            'event' => $payload['event'],
            'payload' => $payload,
            'attempts' => 0,
        ];
    }

    /**
     * Use the given webhook body.
     *
     * @param  array<string, mixed>  $payload
     */
    public function withPayload(array $payload): static
    {
        return $this->state(fn (array $attributes) => [
            'payload_hash' => hash('sha256', (string) json_encode($payload)),
            'event' => $payload['event'],
            'payload' => $payload,
        ]);
    }
}
