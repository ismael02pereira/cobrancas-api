<?php

namespace App\Http\Requests;

use App\Rules\CpfOrCnpj;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'document' => [
                'bail',
                'required',
                'string',
                new CpfOrCnpj,
                Rule::unique('customers')
                    ->where('user_id', $this->user()->id)
                    ->ignore($this->route('customer')),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->document)) {
            $this->merge([
                'document' => strtoupper(preg_replace('/[.\-\/\s]/', '', $this->document)),
            ]);
        }
    }
}
