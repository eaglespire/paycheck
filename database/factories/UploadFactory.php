<?php

namespace Database\Factories;

use App\Enums\UploadStatus;
use App\Enums\UploadType;
use App\Models\Business;
use App\Models\Upload;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Upload>
 */
class UploadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'bank_account_id' => null,
            'uploaded_by_id' => null,
            'type' => UploadType::BankStatement,
            'status' => UploadStatus::Pending,
            'disk' => 'local',
            'path' => 'uploads/'.fake()->uuid().'.pdf',
            'original_name' => 'statement.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => fake()->numberBetween(50_000, 5_000_000),
            'sha256' => hash('sha256', fake()->uuid()),
        ];
    }

    /**
     * Indicate that the file has been read successfully.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UploadStatus::Completed,
            'processed_at' => now(),
        ]);
    }

    /**
     * Indicate that the file could not be read.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UploadStatus::Failed,
            'failure_reason' => 'The file is not a bank statement.',
            'processed_at' => now(),
        ]);
    }
}
