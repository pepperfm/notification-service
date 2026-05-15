<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Enums\DeliveryStatusEnum;
use App\Models\NotificationBatch;
use App\Models\NotificationMessage;

/**
 * @extends Factory<NotificationMessage>
 */
class NotificationMessageFactory extends Factory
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
            'recipient_id' => fake()->uuid(),
            'status' => DeliveryStatusEnum::Queued->value,
            'queued_at' => now(),
        ];
    }

    public function sent(): static
    {
        return $this->state(fn(array $attributes): array => [
            'provider_message_id' => fake()->uuid(),
            'sent_at' => now(),
            'status' => DeliveryStatusEnum::Sent->value,
        ]);
    }

    public function delivered(): static
    {
        return $this->state(fn(array $attributes): array => [
            'delivered_at' => now(),
            'provider_message_id' => fake()->uuid(),
            'sent_at' => now(),
            'status' => DeliveryStatusEnum::Delivered->value,
        ]);
    }

    public function discarded(): static
    {
        return $this->state(fn(array $attributes): array => [
            'discarded_at' => now(),
            'last_error_code' => 'invalid_recipient',
            'last_error_message' => 'Recipient address is invalid.',
            'status' => DeliveryStatusEnum::Discarded->value,
        ]);
    }
}
