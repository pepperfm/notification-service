<?php

declare(strict_types=1);

namespace App\Http\Resources\Concerns;

use BackedEnum;

/* Общий helper для сериализации backed enum значений в API resources. */
trait SerializesBackedEnums
{
    /* Возвращает scalar value для enum или исходное значение для остальных типов. */
    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }
}
