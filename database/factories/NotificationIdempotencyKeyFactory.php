<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\NotificationBatch;
use App\Models\NotificationIdempotencyKey;

/**
 * @extends Factory<NotificationIdempotencyKey>
 */
class NotificationIdempotencyKeyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'batch_id' => NotificationBatch::factory(),
            'completed_at' => now(),
            'idempotency_key' => fake()->uuid(),
            'payload_hash' => hash('sha256', fake()->uuid()),
            'response_body' => ['data' => ['id' => fake()->uuid()]],
            'response_status' => 202,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn(array $attributes): array => [
            'batch_id' => null,
            'completed_at' => null,
            'response_body' => null,
            'response_status' => null,
        ]);
    }
}
