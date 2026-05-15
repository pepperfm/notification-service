<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\DeliveryStatusEnum;
use App\Enums\ProviderResultStatusEnum;

/* Value object результата отправки от provider adapter. */
final readonly class ProviderSendResult
{
    /* Хранит нормализованный статус provider и детали внешней отправки. */
    public function __construct(
        public ProviderResultStatusEnum $status,
        public string $provider,
        public ?string $providerMessageId = null,
        public ?string $errorCode = null,
        public ?string $errorMessage = null,
    ) {
    }

    /* Создает результат, когда provider принял сообщение к отправке. */
    public static function sent(string $provider, string $providerMessageId): self
    {
        return new self(
            status: ProviderResultStatusEnum::Sent,
            provider: $provider,
            providerMessageId: $providerMessageId,
        );
    }

    /* Создает результат, когда provider сразу подтвердил доставку. */
    public static function delivered(string $provider, string $providerMessageId): self
    {
        return new self(
            status: ProviderResultStatusEnum::Delivered,
            provider: $provider,
            providerMessageId: $providerMessageId,
        );
    }

    /* Создает результат для окончательно отклоненного сообщения. */
    public static function discarded(string $provider, string $errorCode, string $errorMessage): self
    {
        return new self(
            status: ProviderResultStatusEnum::Discarded,
            provider: $provider,
            errorCode: $errorCode,
            errorMessage: $errorMessage,
        );
    }

    /* Переводит provider outcome в доменный статус доставки сообщения. */
    public function deliveryStatus(): DeliveryStatusEnum
    {
        return match ($this->status) {
            ProviderResultStatusEnum::Sent => DeliveryStatusEnum::Sent,
            ProviderResultStatusEnum::Delivered => DeliveryStatusEnum::Delivered,
            ProviderResultStatusEnum::Discarded => DeliveryStatusEnum::Discarded,
        };
    }
}
