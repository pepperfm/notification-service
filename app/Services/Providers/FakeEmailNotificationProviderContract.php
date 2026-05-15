<?php

declare(strict_types=1);

namespace App\Services\Providers;

use App\Exceptions\PermanentProviderException;
use App\Exceptions\TemporaryProviderException;
use App\Support\ProviderSendResult;
use App\Contracts\NotificationProviderContract;
use App\Models\NotificationMessage;

/* Fake Email provider для локальных сценариев отправки и тестов. */
final readonly class FakeEmailNotificationProviderContract implements NotificationProviderContract
{
    /* Имя provider сохраняется в delivery attempts. */
    public function name(): string
    {
        return 'fake-email';
    }

    /* Возвращает результат или бросает provider exception согласно fake mode. */
    public function send(NotificationMessage $message): ProviderSendResult
    {
        return match ($this->mode()) {
            'sent' => $this->sent(),
            'delivered' => $this->delivered(),
            'temporary_failure' => $this->temporaryFailure(),
            'permanent_failure' => $this->permanentFailure(),
            default => throw new \InvalidArgumentException("Unsupported fake email provider mode [{$this->mode()}]."),
        };
    }

    /* Читает режим fake provider из config, чтобы тесты могли менять поведение. */
    private function mode(): string
    {
        return (string) config('notifications.fake.email.mode', 'delivered');
    }

    /* Имитирует принятие сообщения без финального delivery confirmation. */
    private function sent(): ProviderSendResult
    {
        $providerMessageId = 'email-' . str()->uuid()->toString();

        return ProviderSendResult::sent($this->name(), $providerMessageId);
    }

    /* Имитирует синхронно подтвержденную доставку. */
    private function delivered(): ProviderSendResult
    {
        $providerMessageId = 'email-' . str()->uuid()->toString();

        return ProviderSendResult::delivered($this->name(), $providerMessageId);
    }

    /* Имитирует retryable сбой provider. */
    private function temporaryFailure(): ProviderSendResult
    {
        throw TemporaryProviderException::unavailable($this->name());
    }

    /* Имитирует окончательный отказ provider. */
    private function permanentFailure(): ProviderSendResult
    {
        throw PermanentProviderException::invalidRecipient($this->name());
    }
}
