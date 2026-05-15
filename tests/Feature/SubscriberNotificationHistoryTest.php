<?php

declare(strict_types=1);

use App\Enums\DeliveryStatusEnum;
use App\Models\NotificationBatch;
use App\Models\NotificationDeliveryAttempt;
use App\Models\NotificationMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('returns subscriber notifications newest first with batch metadata and attempts', function (): void {
    $recipientId = 'subscriber-history-1';
    $olderBatch = NotificationBatch::factory()->sms()->create([
        'message_subject' => 'Older subject',
    ]);
    $newerBatch = NotificationBatch::factory()->sms()->create([
        'message_subject' => 'Subject for history',
    ]);

    $older = NotificationMessage::factory()
        ->for($olderBatch, 'batch')
        ->sent()
        ->create([
            'created_at' => now()->subDay(),
            'recipient_id' => $recipientId,
        ]);

    $newer = NotificationMessage::factory()
        ->for($newerBatch, 'batch')
        ->delivered()
        ->create([
            'created_at' => now(),
            'recipient_id' => $recipientId,
        ]);

    NotificationDeliveryAttempt::factory()
        ->for($newer, 'message')
        ->create([
            'attempt_number' => 1,
            'status_after' => DeliveryStatusEnum::Delivered->value,
        ]);

    $this
        ->getJson("/api/v1/subscribers/$recipientId/notifications?per_page=10")
        ->assertOk()
        ->assertJsonPath('data.0.id', $newer->id)
        ->assertJsonPath('data.0.status', 'delivered')
        ->assertJsonPath('data.0.batch.id', $newerBatch->id)
        ->assertJsonPath('data.0.batch.message_subject', 'Subject for history')
        ->assertJsonPath('data.0.attempts.0.message_id', $newer->id)
        ->assertJsonPath('data.1.id', $older->id)
        ->assertJsonPath('meta.total', 2);
});

it('returns an empty collection for an unknown subscriber', function (): void {
    $this
        ->getJson('/api/v1/subscribers/unknown-recipient/notifications')
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('meta.total', 0);
});

it('validates pagination parameters', function (): void {
    $this
        ->getJson('/api/v1/subscribers/subscriber-history-1/notifications?per_page=101')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['per_page']);
});
