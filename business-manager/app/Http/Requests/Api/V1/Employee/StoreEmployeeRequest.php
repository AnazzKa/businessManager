<?php

namespace App\Http\Requests\Api\V1\Employee;

use Illuminate\Foundation\Http\FormRequest;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'employee_code' => ['sometimes', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'nullable', 'string'],
            'role' => ['sometimes', 'nullable', 'string', 'max:100'],
            'salary_type' => ['required', 'string', 'in:daily,weekly,monthly'],
            'daily_rate' => ['sometimes', 'integer', 'min:0'],
            'weekly_rate' => ['sometimes', 'integer', 'min:0'],
            'monthly_salary' => ['sometimes', 'integer', 'min:0'],
            'joining_date' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
