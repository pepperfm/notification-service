<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use App\Enums\DeliveryStatusEnum;
use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationPriorityEnum;
use App\Exceptions\IdempotencyConflictException;
use App\Jobs\SendNotificationJob;
use App\Models\NotificationBatch;
use App\Models\NotificationIdempotencyKey;
use App\Models\NotificationMessage;

/* Создает batch, сообщения и jobs для bulk-заявки с idempotency защитой. */
final readonly class SubmitBulkNotificationService
{
    /**
     * @param array<string, mixed> $validated
     *
     * @throws \Throwable
     */
    public function submit(array $validated): NotificationBatch
    {
        $channel = Arr::toEnum($validated, 'channel', NotificationChannelEnum::class);
        $priority = Arr::toEnum($validated, 'priority', NotificationPriorityEnum::class);

        if (!$channel instanceof NotificationChannelEnum || !$priority instanceof NotificationPriorityEnum) {
            throw new \InvalidArgumentException('Notification channel and priority must be valid enum values.');
        }

        $idempotencyKey = Arr::toString($validated, 'idempotency_key', '', true);
        $messageBody = Arr::toString($validated, 'message.body', '', true);
        $messageSubject = Arr::toString($validated, 'message.subject', null, true);
        $recipients = $this->recipients($validated);
        $payloadHash = $this->payloadHash($channel, $priority, $messageSubject, $messageBody, $recipients);
        $idempotencyKeyHash = hash('sha256', $idempotencyKey);

        return DB::transaction(function () use (
            $channel,
            $idempotencyKey,
            $idempotencyKeyHash,
            $messageBody,
            $messageSubject,
            $payloadHash,
            $priority,
            $recipients,
        ): NotificationBatch {
            $existingRecord = NotificationIdempotencyKey::query()
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();
            if ($existingRecord instanceof NotificationIdempotencyKey) {
                return $this->handleExistingIdempotencyRecord(
                    record: $existingRecord,
                    expectedPayloadHash: $payloadHash,
                    idempotencyKeyHash: $idempotencyKeyHash,
                );
            }

            $record = NotificationIdempotencyKey::query()->create([
                'idempotency_key' => $idempotencyKey,
                'payload_hash' => $payloadHash,
            ]);

            $batch = NotificationBatch::query()->create([
                'accepted_at' => now(),
                'channel' => $channel,
                'idempotency_key' => $idempotencyKey,
                'message_body' => $messageBody,
                'message_subject' => blank($messageSubject) ? null : $messageSubject,
                'priority' => $priority,
                'total_recipients' => count($recipients),
            ]);

            $batch->messages()->saveMany(array_map(
                static fn(string $recipientId): NotificationMessage => new NotificationMessage([
                    'queued_at' => now(),
                    'recipient_id' => $recipientId,
                    'status' => DeliveryStatusEnum::Queued,
                ]),
                $recipients,
            ));

            $record->complete($batch, 202, [
                'data' => [
                    'id' => $batch->id,
                    'type' => 'notification_batch',
                ],
            ]);
            $record->save();

            $batch->load('messages');
            $this->dispatchMessages($batch, $priority);

            return $batch;
        });
    }

    private function handleExistingIdempotencyRecord(
        NotificationIdempotencyKey $record,
        string $expectedPayloadHash,
        string $idempotencyKeyHash,
    ): NotificationBatch {
        /* Один idempotency key допустим только для идентичного payload. */
        if ($record->payload_hash !== $expectedPayloadHash) {
            throw new IdempotencyConflictException($idempotencyKeyHash);
        }

        return $record->batch()->with('messages')->firstOrFail();
    }

    private function dispatchMessages(
        NotificationBatch $batch,
        NotificationPriorityEnum $priority,
    ): void {
        /* Очередь выбирается один раз на batch по приоритету рассылки. */
        $queueName = $priority->queueName();

        foreach ($batch->messages as $message) {
            SendNotificationJob::dispatch($message->id)
                ->onQueue($queueName)
                ->afterCommit();
        }
    }

    /**
     * @param array<string, mixed> $validated
     *
     * @return array<int, string>
     */
    private function recipients(array $validated): array
    {
        return array_values(array_map(
            static fn(mixed $recipientId): string => (string) $recipientId,
            Arr::toArray($validated, 'recipients'),
        ));
    }

    /**
     * @param array<int, string> $recipients
     * @param NotificationChannelEnum $channel
     * @param NotificationPriorityEnum $priority
     * @param ?string $messageSubject
     * @param string $messageBody
     */
    private function payloadHash(
        NotificationChannelEnum $channel,
        NotificationPriorityEnum $priority,
        ?string $messageSubject,
        string $messageBody,
        array $recipients,
    ): string {
        $normalizedRecipients = $recipients;
        sort($normalizedRecipients);

        return hash('sha256', json_encode([
            'channel' => $channel->value,
            'message' => [
                'body' => $messageBody,
                'subject' => blank($messageSubject) ? null : $messageSubject,
            ],
            'priority' => $priority->value,
            'recipients' => $normalizedRecipients,
        ], JSON_THROW_ON_ERROR));
    }
}
