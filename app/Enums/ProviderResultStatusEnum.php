<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/* Нормализованный результат отправки от provider adapter. */
enum ProviderResultStatusEnum: string
{
    use HasValues;

    case Sent = 'sent';
    case Delivered = 'delivered';
    case Discarded = 'discarded';
}
