<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChargeRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')->where('user_id', $this->user()->id),
            ],
            'description' => ['required', 'string', 'max:255'],
            'total_cents' => ['required', 'integer', 'min:100', 'max:100000000000'],
            'installments' => ['required', 'integer', 'between:1,60'],
            'first_due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'fine_bps' => ['sometimes', 'integer', 'between:0,1000'],
            'monthly_interest_bps' => ['sometimes', 'integer', 'between:0,1000'],
        ];
    }
}
