<?php

declare(strict_types=1);

namespace App\Exceptions;

/* Исключение для повторного idempotency key с другим payload. */
final class IdempotencyConflictException extends \Exception
{
    public function __construct(
        public readonly string $idempotencyKeyHash,
    ) {
        parent::__construct('Idempotency key was already used with a different payload.');
    }

    /* Создает исключение, сохраняя в нем только hash исходного ключа. */
    public static function forKey(string $idempotencyKey): self
    {
        return new self(hash('sha256', $idempotencyKey));
    }
}
