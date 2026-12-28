<?php

namespace App\Http\Requests\Api\V1\Salary;

use Illuminate\Foundation\Http\FormRequest;

class CalculateSalaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'uuid', 'exists:employees,id'],
            'project_id' => ['sometimes', 'nullable', 'uuid', 'exists:projects,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'bonus_amount' => ['sometimes', 'integer', 'min:0'],
            'deduction_amount' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
