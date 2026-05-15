<?php

declare(strict_types=1);

use App\Enums\DeliveryStatusEnum;
use App\Exceptions\TemporaryProviderException;
use App\Jobs\SendNotificationJob;
use App\Models\NotificationBatch;
use App\Models\NotificationMessage;
use App\Services\SendNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('records a successful delivery attempt and marks the message delivered', function (): void {
    config(['notifications.fake.sms.mode' => 'delivered']);

    $batch = NotificationBatch::factory()->sms()->create();
    $message = NotificationMessage::factory()->for($batch, 'batch')->create();

    (new SendNotificationJob($message->id))->handle(app(SendNotificationService::class));

    $message->refresh();
    $attempt = $message->attempts()->firstOrFail();

    expect($message->status)->toBe(DeliveryStatusEnum::Delivered)
        ->and($message->provider_message_id)->not->toBeNull()
        ->and($attempt->attempt_number)->toBe(1)
        ->and($attempt->status_before)->toBe(DeliveryStatusEnum::Queued)
        ->and($attempt->status_after)->toBe(DeliveryStatusEnum::Delivered)
        ->and($attempt->provider_message_id)->toBe($message->provider_message_id);
});

it('marks permanent provider failures as discarded without throwing', function (): void {
    config(['notifications.fake.sms.mode' => 'permanent_failure']);

    $batch = NotificationBatch::factory()->sms()->create();
    $message = NotificationMessage::factory()->for($batch, 'batch')->create();

    (new SendNotificationJob($message->id))->handle(app(SendNotificationService::class));

    $message->refresh();
    $attempt = $message->attempts()->firstOrFail();

    expect($message->status)->toBe(DeliveryStatusEnum::Discarded)
        ->and($message->last_error_code)->toBe('invalid_recipient')
        ->and($attempt->status_after)->toBe(DeliveryStatusEnum::Discarded)
        ->and($attempt->error_code)->toBe('invalid_recipient');
});

it('records temporary provider failures and lets the job retry', function (): void {
    config(['notifications.fake.sms.mode' => 'temporary_failure']);

    $batch = NotificationBatch::factory()->sms()->create();
    $message = NotificationMessage::factory()->for($batch, 'batch')->create();
    $job = new SendNotificationJob($message->id);

    expect(fn() => $job->handle(app(SendNotificationService::class)))
        ->toThrow(TemporaryProviderException::class);

    $message->refresh();
    $attempt = $message->attempts()->firstOrFail();

    expect($message->status)->toBe(DeliveryStatusEnum::Queued)
        ->and($attempt->status_before)->toBe(DeliveryStatusEnum::Queued)
        ->and($attempt->status_after)->toBeNull()
        ->and($attempt->error_code)->toBe('temporary_unavailable')
        ->and($attempt->finished_at)->not->toBeNull();
});

it('skips already terminal messages without creating a new attempt', function (): void {
    config(['notifications.fake.sms.mode' => 'permanent_failure']);

    $batch = NotificationBatch::factory()->sms()->create();
    $message = NotificationMessage::factory()->for($batch, 'batch')->delivered()->create();

    (new SendNotificationJob($message->id))->handle(app(SendNotificationService::class));

    $message->refresh();

    expect($message->status)->toBe(DeliveryStatusEnum::Delivered)
        ->and($message->attempts()->count())->toBe(0);
});

it('marks a non terminal message discarded when retries are exhausted', function (): void {
    $batch = NotificationBatch::factory()->sms()->create();
    $message = NotificationMessage::factory()->for($batch, 'batch')->create();

    (new SendNotificationJob($message->id))
        ->failed(TemporaryProviderException::unavailable('fake-sms'));

    $message->refresh();

    expect($message->status)->toBe(DeliveryStatusEnum::Discarded)
        ->and($message->last_error_code)->toBe('retry_exhausted');
});
