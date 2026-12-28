<?php

namespace App\Http\Requests\Api\V1\Contract;

use Illuminate\Foundation\Http\FormRequest;

class StoreContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'uuid'],
            'contract_number' => ['required', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'contract_date' => ['sometimes', 'nullable', 'date'],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'completion_date' => ['sometimes', 'nullable', 'date'],
            'agreed_amount' => ['required', 'integer', 'min:0'],
            'advance_expected' => ['sometimes', 'integer', 'min:0'],
            'included_work' => ['sometimes', 'nullable', 'string'],
            'excluded_work' => ['sometimes', 'nullable', 'string'],
            'payment_terms' => ['sometimes', 'nullable', 'string'],
            'terms_conditions' => ['sometimes', 'nullable', 'string'],
            'document_path' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
