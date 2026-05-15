<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationPriorityEnum;

/* Валидирует контракт bulk-заявки на отправку уведомлений. */
class SubmitBulkNotificationRequest extends FormRequest
{
    /* API пока не требует авторизации на уровне FormRequest. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array|string|ValidationRule>
     */
    public function rules(): array
    {
        return [
            'channel' => ['required', Rule::enum(NotificationChannelEnum::class)],
            'idempotency_key' => ['required', 'string', 'max:255'],
            'message' => ['required', 'array'],
            'message.body' => ['required', 'string', 'max:5000'],
            'message.subject' => ['nullable', 'string', 'max:255'],
            'priority' => ['required', Rule::enum(NotificationPriorityEnum::class)],
            'recipients' => ['required', 'array', 'min:1', 'max:1000'],
            'recipients.*' => ['required', 'string', 'distinct', 'max:255'],
        ];
    }

    /* Поддерживает Idempotency-Key header как источник idempotency_key. */
    protected function prepareForValidation(): void
    {
        if (blank($this->input('idempotency_key')) && filled($this->header('Idempotency-Key'))) {
            $this->merge([
                'idempotency_key' => str((string) $this->header('Idempotency-Key'))->trim()->value(),
            ]);
        }
    }
}
