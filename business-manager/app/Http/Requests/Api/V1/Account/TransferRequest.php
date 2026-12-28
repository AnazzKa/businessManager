<?php

namespace App\Http\Requests\Api\V1\Account;

use Illuminate\Foundation\Http\FormRequest;

class TransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from_account_id' => ['required', 'uuid', 'exists:accounts,id'],
            'to_account_id' => ['required', 'uuid', 'different:from_account_id', 'exists:accounts,id'],
            'amount' => ['required', 'integer', 'min:1'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'transfer_date' => ['sometimes', 'date'],
        ];
    }
}
