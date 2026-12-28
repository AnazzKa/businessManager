<?php

namespace App\Http\Requests\Api\V1\Account;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_name' => ['sometimes', 'string', 'max:255'],
            'account_type' => ['sometimes', 'string', 'in:cash,bank,upi,other'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
