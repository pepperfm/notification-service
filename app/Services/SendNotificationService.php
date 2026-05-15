<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Enums\DeliveryStatusEnum;
use App\Exceptions\PermanentProviderException;
use App\Exceptions\TemporaryProviderException;
use App\Models\NotificationDeliveryAttempt;
use App\Models\NotificationMessage;
use App\Support\ProviderSendResult;

/* Выполняет отправку одного сообщения и фиксирует delivery attempt. */
final readonly class SendNotificationService
{
    public function __construct(
        private NotificationProviderManager $providers,
    ) {
    }

    public function send(string $messageId): void
    {
        $message = NotificationMessage::query()
            ->with('batch')
            ->findOrFail($messageId);

        /* Повторный job не должен вызывать provider для финального статуса. */
        if ($message->isTerminal()) {
            return;
        }

        $provider = $this->providers->forMessage($message);
        $attempt = $this->startAttempt($message, $provider->name());

        try {
            $result = $provider->send($message);
        } catch (TemporaryProviderException $e) {
            $this->recordTemporaryFailure($attempt, $e);

            throw $e;
        } catch (PermanentProviderException $e) {
            $this->recordPermanentFailure($message, $attempt, $e);

            return;
        }

        $this->recordProviderResult($message, $attempt, $result);
    }

    /**
     * @throws \Throwable
     *
     * @param string $messageId
     * @param \Throwable $e
     */
    public function markRetryExhausted(string $messageId, \Throwable $e): void
    {
        DB::transaction(static function () use ($e, $messageId): void {
            $message = NotificationMessage::query()->lockForUpdate()->find($messageId);
            if (!$message instanceof NotificationMessage || $message->isTerminal()) {
                return;
            }

            $message->markDiscarded('retry_exhausted', $e->getMessage());
            $message->save();

            logger()->warning('Notification retries exhausted', [
                'message_id' => $message->id,
                'status_after' => $message->status->value,
            ]);
        });
    }

    private function startAttempt(NotificationMessage $message, string $provider): NotificationDeliveryAttempt
    {
        /* Attempt number монотонен в пределах одного сообщения. */
        return NotificationDeliveryAttempt::query()->create([
            'attempt_number' => ((int) $message->attempts()->max('attempt_number')) + 1,
            'message_id' => $message->id,
            'provider' => $provider,
            'started_at' => now(),
            'status_before' => $message->status,
        ]);
    }

    /**
     * @throws \Throwable
     *
     * @param NotificationMessage $message
     * @param NotificationDeliveryAttempt $attempt
     * @param ProviderSendResult $result
     */
    private function recordProviderResult(
        NotificationMessage $message,
        NotificationDeliveryAttempt $attempt,
        ProviderSendResult $result,
    ): void {
        DB::transaction(static function () use ($attempt, $message, $result): void {
            $message->refresh();

            /* Защищает от гонки, если сообщение стало финальным во время отправки. */
            if ($message->isTerminal()) {
                $attempt->finish($message->status);
                $attempt->save();

                return;
            }

            $message->applyProviderResult($result);
            $message->save();

            $attempt->finish($message->status, $result);
            $attempt->save();
        });
    }

    private function recordTemporaryFailure(
        NotificationDeliveryAttempt $attempt,
        TemporaryProviderException $e,
    ): void {
        /* Временная ошибка сохраняется в attempt, но сообщение остается retryable. */
        $attempt->error_code = $e->errorCode;
        $attempt->error_message = $e->getMessage();
        $attempt->finished_at = now();
        $attempt->save();
    }

    /**
     * @throws \Throwable
     *
     * @param NotificationMessage $message
     * @param NotificationDeliveryAttempt $attempt
     * @param PermanentProviderException $e
     */
    private function recordPermanentFailure(
        NotificationMessage $message,
        NotificationDeliveryAttempt $attempt,
        PermanentProviderException $e,
    ): void {
        DB::transaction(static function () use ($attempt, $e, $message): void {
            $message->refresh();

            /* Permanent failure не должен перезаписать уже финализированное сообщение. */
            if ($message->isTerminal()) {
                $attempt->finish($message->status);
                $attempt->save();

                return;
            }

            $statusBefore = $message->status;
            $message->markDiscarded($e->errorCode, $e->getMessage());
            $message->save();

            $attempt->error_code = $e->errorCode;
            $attempt->error_message = $e->getMessage();
            $attempt->status_after = DeliveryStatusEnum::Discarded;
            $attempt->finished_at = now();
            $attempt->save();

            logger()->warning('Notification status transitioned to discarded', [
                'error_code' => $e->errorCode,
                'message_id' => $message->id,
                'provider' => $e->provider,
                'status_after' => $message->status->value,
                'status_before' => $statusBefore->value,
            ]);
        });
    }
}
