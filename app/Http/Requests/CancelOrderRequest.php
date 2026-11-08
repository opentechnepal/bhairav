<?php

namespace App\Http\Requests;

use App\Support\OrderCancellationReasons;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CancelOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');

        return $order !== null && (int) $order->user_id === (int) $this->user()?->id;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason_code' => ['nullable', 'string', Rule::in(OrderCancellationReasons::codes())],
            'reason_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function cancellationNote(): string
    {
        return OrderCancellationReasons::buildNote(
            $this->validated('reason_code'),
            $this->validated('reason_note'),
        );
    }
}
