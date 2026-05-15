<?php

declare(strict_types=1);

namespace App\Enums\Concerns;

use BackedEnum;

/**
 * @phpstan-require-implements BackedEnum
 */
trait HasValues
{
    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(
            static fn(BackedEnum $case): string => (string) $case->value,
            static::cases(),
        );
    }
}
