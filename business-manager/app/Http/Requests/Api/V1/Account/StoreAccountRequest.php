<?php

namespace App\Http\Requests\Api\V1\Account;

use Illuminate\Foundation\Http\FormRequest;

class StoreAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_name' => ['required', 'string', 'max:255'],
            'account_type' => ['required', 'string', 'in:cash,bank,upi,other'],
            'opening_balance' => ['sometimes', 'integer'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (!$this->has('opening_balance')) {
            $this->merge(['opening_balance' => 0]);
        }
    }
}
