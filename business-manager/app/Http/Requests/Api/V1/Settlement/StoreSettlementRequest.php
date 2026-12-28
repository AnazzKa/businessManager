<?php

namespace App\Http\Requests\Api\V1\Settlement;

use Illuminate\Foundation\Http\FormRequest;

class StoreSettlementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'uuid', 'exists:employees,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'cash_returned' => ['sometimes', 'integer', 'min:0'],
            'salary_paid' => ['sometimes', 'integer', 'min:0'],
            'adjustments' => ['sometimes', 'integer'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
