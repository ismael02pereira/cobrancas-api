<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentWebhookRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'event_id' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:255'],
            'data' => ['required', 'array'],
            'data.reference' => ['required', 'uuid'],
            'data.paid_cents' => ['required', 'integer', 'min:1'],
            'data.paid_at' => ['required', 'date'],
        ];
    }
}
