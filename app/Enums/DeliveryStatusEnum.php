<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/* Статусы жизненного цикла сообщения для конкретного получателя. */
enum DeliveryStatusEnum: string
{
    use HasValues;

    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Discarded = 'discarded';

    /* Определяет, можно ли больше менять сообщение после этого статуса. */
    public function isTerminal(): bool
    {
        return match ($this) {
            self::Delivered, self::Discarded => true,
            self::Queued, self::Sent => false,
        };
    }

    /* Проверяет допустимость перехода между статусами доставки. */
    public function canTransitionTo(self $next): bool
    {
        if ($this === $next) {
            return true;
        }

        return match ($this) {
            self::Queued => in_array($next, [self::Sent, self::Delivered, self::Discarded], true),
            self::Sent => in_array($next, [self::Delivered, self::Discarded], true),
            self::Delivered, self::Discarded => false,
        };
    }
}
