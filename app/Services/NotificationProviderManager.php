<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\NotificationChannelEnum;
use App\Services\Providers\FakeEmailNotificationProviderContract;
use App\Services\Providers\FakeSmsNotificationProviderContract;
use App\Contracts\NotificationProviderContract;
use App\Models\NotificationMessage;

/* Выбирает provider adapter по каналу сообщения. */
final readonly class NotificationProviderManager
{
    /* Загружает batch и резолвит provider по channel. */
    public function forMessage(NotificationMessage $message): NotificationProviderContract
    {
        $message->loadMissing('batch');

        return $this->forChannel($message->batch->channel);
    }

    /* Преобразует строковую настройку provider в конкретный adapter. */
    public function forChannel(NotificationChannelEnum $channel): NotificationProviderContract
    {
        $providerName = (string) config("notifications.providers.$channel->value");

        return match ($providerName) {
            'fake-sms' => app(FakeSmsNotificationProviderContract::class),
            'fake-email' => app(FakeEmailNotificationProviderContract::class),
            default => throw new \InvalidArgumentException("Unsupported notification provider [$providerName]."),
        };
    }
}
