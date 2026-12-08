<?php

namespace App\Models;

use Database\Factories\PaystackEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A signed webhook from Paystack, stored before it is processed.
 *
 * @property int $id
 * @property string $payload_hash
 * @property string $event
 * @property array<string, mixed> $payload
 * @property Carbon|null $processed_at
 * @property int $attempts
 * @property string|null $last_error
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['payload_hash', 'event', 'payload', 'processed_at', 'attempts', 'last_error'])]
class PaystackEvent extends Model
{
    /** @use HasFactory<PaystackEventFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    /**
     * Get the event's data object.
     *
     * @return array<string, mixed>
     */
    public function data(): array
    {
        $data = $this->payload['data'] ?? [];

        return is_array($data) ? $data : [];
    }
}
