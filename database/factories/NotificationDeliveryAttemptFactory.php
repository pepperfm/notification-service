<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Enums\DeliveryStatusEnum;
use App\Models\NotificationDeliveryAttempt;
use App\Models\NotificationMessage;

/**
 * @extends Factory<NotificationDeliveryAttempt>
 */
class NotificationDeliveryAttemptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'message_id' => NotificationMessage::factory(),
            'attempt_number' => 1,
            'provider' => 'fake-sms',
            'status_before' => DeliveryStatusEnum::Queued->value,
            'status_after' => DeliveryStatusEnum::Sent->value,
            'provider_message_id' => fake()->uuid(),
            'started_at' => now(),
            'finished_at' => now(),
        ];
    }

    public function failedTemporarily(): static
    {
        return $this->state(fn(array $attributes): array => [
            'error_code' => 'temporary_unavailable',
            'error_message' => 'Provider is temporarily unavailable.',
            'finished_at' => null,
            'provider_message_id' => null,
            'status_after' => null,
        ]);
    }

    public function discarded(): static
    {
        return $this->state(fn(array $attributes): array => [
            'error_code' => 'invalid_recipient',
            'error_message' => 'Recipient address is invalid.',
            'provider_message_id' => null,
            'status_after' => DeliveryStatusEnum::Discarded->value,
        ]);
    }
}
