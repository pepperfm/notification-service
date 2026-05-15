<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationPriorityEnum;
use App\Models\NotificationBatch;

/**
 * @extends Factory<NotificationBatch>
 */
class NotificationBatchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'idempotency_key' => fake()->uuid(),
            'channel' => fake()->randomElement(NotificationChannelEnum::values()),
            'priority' => fake()->randomElement(NotificationPriorityEnum::values()),
            'message_subject' => fake()->sentence(3),
            'message_body' => fake()->paragraph(),
            'total_recipients' => 1,
            'accepted_at' => now(),
        ];
    }

    public function sms(): static
    {
        return $this->state(fn(array $attributes): array => [
            'channel' => NotificationChannelEnum::Sms->value,
        ]);
    }

    public function email(): static
    {
        return $this->state(fn(array $attributes): array => [
            'channel' => NotificationChannelEnum::Email->value,
        ]);
    }

    public function transactional(): static
    {
        return $this->state(fn(array $attributes): array => [
            'priority' => NotificationPriorityEnum::Transactional->value,
        ]);
    }

    public function marketing(): static
    {
        return $this->state(fn(array $attributes): array => [
            'priority' => NotificationPriorityEnum::Marketing->value,
        ]);
    }
}
