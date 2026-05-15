<?php

declare(strict_types=1);

use App\Jobs\SendNotificationJob;
use App\Models\NotificationBatch;
use App\Models\NotificationMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

it('accepts a valid bulk request and dispatches transactional messages to the high queue', function (): void {
    Queue::fake();

    $response = $this
        ->withHeader('Idempotency-Key', 'submit-high-key')
        ->postJson('/api/v1/notifications/bulk', bulkNotificationPayload());

    $response
        ->assertAccepted()
        ->assertJsonPath('data.channel', 'sms')
        ->assertJsonPath('data.priority', 'transactional')
        ->assertJsonPath('data.total_recipients', 2)
        ->assertJsonCount(2, 'data.messages');

    expect(NotificationBatch::query()->count())->toBe(1)
        ->and(NotificationMessage::query()->count())->toBe(2);

    Queue::assertPushed(SendNotificationJob::class, 2);
    Queue::assertPushedOn('notifications-high', SendNotificationJob::class);
});

it('dispatches marketing messages to the default notification queue', function (): void {
    Queue::fake();

    $payload = bulkNotificationPayload([
        'priority' => 'marketing',
    ]);

    $this
        ->withHeader('Idempotency-Key', 'submit-default-key')
        ->postJson('/api/v1/notifications/bulk', $payload)
        ->assertAccepted();

    Queue::assertPushed(SendNotificationJob::class, 2);
    Queue::assertPushedOn('notifications-default', SendNotificationJob::class);
});

it('rejects invalid submission payloads', function (): void {
    Queue::fake();

    $this
        ->postJson('/api/v1/notifications/bulk', [
            'channel' => 'push',
            'message' => [
                'body' => '',
            ],
            'priority' => 'urgent',
            'recipients' => [],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'channel',
            'idempotency_key',
            'message.body',
            'priority',
            'recipients',
        ]);

    Queue::assertNothingPushed();
});

it('replays identical idempotent requests without duplicating records or jobs', function (): void {
    Queue::fake();

    $payload = bulkNotificationPayload();

    $first = $this
        ->withHeader('Idempotency-Key', 'same-payload-key')
        ->postJson('/api/v1/notifications/bulk', $payload)
        ->assertAccepted();

    $second = $this
        ->withHeader('Idempotency-Key', 'same-payload-key')
        ->postJson('/api/v1/notifications/bulk', $payload)
        ->assertAccepted();

    expect($second->json('data.id'))->toBe($first->json('data.id'))
        ->and(NotificationBatch::query()->count())->toBe(1)
        ->and(NotificationMessage::query()->count())->toBe(2);

    Queue::assertPushed(SendNotificationJob::class, 2);
});

it('returns a conflict when an idempotency key is reused with a different payload', function (): void {
    Queue::fake();

    $this
        ->withHeader('Idempotency-Key', 'conflict-key')
        ->postJson('/api/v1/notifications/bulk', bulkNotificationPayload())
        ->assertAccepted();

    $this
        ->withHeader('Idempotency-Key', 'conflict-key')
        ->postJson('/api/v1/notifications/bulk', bulkNotificationPayload([
            'message' => [
                'subject' => 'Changed',
                'body' => 'Different body',
            ],
        ]))
        ->assertConflict();

    expect(NotificationBatch::query()->count())->toBe(1)
        ->and(NotificationMessage::query()->count())->toBe(2);

    Queue::assertPushed(SendNotificationJob::class, 2);
});

/**
 * @param array<string, mixed> $overrides
 *
 * @return array<string, mixed>
 */
function bulkNotificationPayload(array $overrides = []): array
{
    return array_replace_recursive([
        'channel' => 'sms',
        'message' => [
            'subject' => 'Login code',
            'body' => 'Your login code is 123456.',
        ],
        'priority' => 'transactional',
        'recipients' => [
            'subscriber-1',
            'subscriber-2',
        ],
    ], $overrides);
}
